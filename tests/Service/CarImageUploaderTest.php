<?php

namespace App\Tests\Service;

use App\Entity\Car;
use App\Entity\CarImage;
use App\Enum\Fuel;
use App\Enum\Transmission;
use App\Repository\CarImageRepository;
use App\Repository\CarRepository;
use App\Service\CarImageUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

final class CarImageUploaderTest extends KernelTestCase
{
    /** Smallest valid PNG (1×1 px). */
    private const PNG_1PX = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private string $uploadDir;
    private CarImageUploader $uploader;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->em->createQuery('DELETE FROM '.CarImage::class)->execute();
        $this->em->createQuery('DELETE FROM '.Car::class)->execute();

        // A throwaway folder instead of public/uploads/cars, so tests never touch real photos.
        $this->uploadDir = sys_get_temp_dir().'/car-uploads-'.bin2hex(random_bytes(4));
        $this->uploader = new CarImageUploader(
            $container->get(SluggerInterface::class),
            $container->get(CarRepository::class),
            $container->get(CarImageRepository::class),
            $this->uploadDir,
        );
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->uploadDir);
        parent::tearDown();
    }

    public function testCoverIsStoredInTheBrandModelFolder(): void
    {
        $car = $this->car('Citroën', 'C3');

        $this->uploader->attach($car, $this->png('photo.png'));

        self::assertMatchesRegularExpression('#^citroen-c3/[0-9a-f]{16}\.png$#', $car->getCoverImage());
        self::assertFileExists($this->uploadDir.'/'.$car->getCoverImage());
    }

    public function testCoverIsAlsoTheFirstGalleryImage(): void
    {
        $car = $this->car();

        $this->uploader->attach($car, $this->png('cover.png'), [$this->png('a.png'), $this->png('b.png')]);

        $paths = $this->paths($car);
        self::assertCount(3, $paths);
        self::assertSame($car->getCoverImage(), $paths[0]);
        self::assertCount(3, array_unique($paths), 'each upload gets its own file name');
        foreach ($paths as $path) {
            self::assertFileExists($this->uploadDir.'/'.$path);
        }
    }

    public function testWithoutNewCoverTheCurrentOneIsKept(): void
    {
        $car = $this->car()->setCoverImage('peugeot-208/1.webp');

        $this->uploader->attach($car, null, [$this->png('a.png')]);

        self::assertSame('peugeot-208/1.webp', $car->getCoverImage());
        self::assertCount(1, $car->getImages());
    }

    public function testExtensionComesFromTheContentNotFromTheFileName(): void
    {
        $car = $this->car();

        // A PNG renamed "shell.php" must never be saved as a .php file in public/.
        $this->uploader->attach($car, $this->png('shell.php'));

        self::assertStringEndsWith('.png', $car->getCoverImage());
    }

    public function testDetachTakesImagesOutOfTheCar(): void
    {
        $car = $this->car();
        $this->uploader->attach($car, $this->png('cover.png'), [$this->png('a.png')]);
        $galleryImage = $car->getImages()->last();

        $removed = $this->uploader->detach($car, [$galleryImage]);

        self::assertSame([$galleryImage->getImagePath()], $removed);
        self::assertCount(1, $car->getImages());
        self::assertFileExists($this->uploadDir.'/'.$removed[0], 'files are only deleted by deleteUnusedFiles(), after flush');
    }

    public function testUploadedFileIsDeletedOnlyOnceNoCarUsesIt(): void
    {
        $car = $this->car();
        $this->uploader->attach($car, $this->png('cover.png'));
        $this->save($car);
        $path = $car->getCoverImage();

        $this->uploader->deleteUnusedFiles([$path]);
        self::assertFileExists($this->uploadDir.'/'.$path, 'still the cover of a car');

        $this->em->remove($car);
        $this->em->flush();
        $this->uploader->deleteUnusedFiles([$path]);

        self::assertFileDoesNotExist($this->uploadDir.'/'.$path);
        self::assertDirectoryDoesNotExist($this->uploadDir.'/peugeot-208', 'empty model folder removed');
    }

    public function testFixturePhotosAreNeverDeleted(): void
    {
        // Versioned in git and shared by several fixture cars: not created by the uploader.
        (new Filesystem())->dumpFile($this->uploadDir.'/peugeot-208/1.webp', 'photo');

        $this->uploader->deleteUnusedFiles(['peugeot-208/1.webp', 'placeholder.svg']);

        self::assertFileExists($this->uploadDir.'/peugeot-208/1.webp');
    }

    private function car(string $brand = 'Peugeot', string $model = '208'): Car
    {
        return (new Car())->setBrand($brand)->setModel($model);
    }

    private function save(Car $car): void
    {
        $car->setKilometers(1000)->setPrice(10000)->setOwners(1)->setEngineSize(1199)->setPower(100)
            ->setFuel(Fuel::Essence)->setTransmission(Transmission::Manuelle)
            ->setRegistrationDate(new \DateTime('2021-01-01'))->setDescription('Test')->setOptions('GPS');
        $this->em->persist($car);
        $this->em->flush();
    }

    /** @return list<string> */
    private function paths(Car $car): array
    {
        return array_values($car->getImages()->map(static fn (CarImage $image) => $image->getImagePath())->toArray());
    }

    private function png(string $clientName): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'car');
        file_put_contents($path, base64_decode(self::PNG_1PX));

        return new UploadedFile($path, $clientName, null, null, true);
    }
}
