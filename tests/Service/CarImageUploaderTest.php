<?php

namespace App\Tests\Service;

use App\Entity\Car;
use App\Service\CarImageUploader;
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

    protected function setUp(): void
    {
        self::bootKernel();

        // A throwaway folder instead of public/uploads/cars, so tests never touch real photos.
        $this->uploadDir = sys_get_temp_dir().'/car-uploads-'.bin2hex(random_bytes(4));
        $this->uploader = new CarImageUploader(static::getContainer()->get(SluggerInterface::class), $this->uploadDir);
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

        $paths = $car->getImages()->map(static fn ($image) => $image->getImagePath())->toArray();
        self::assertCount(3, $paths);
        self::assertSame($car->getCoverImage(), $paths[0]);
        self::assertCount(3, array_unique($paths), 'each upload gets its own file name');
        foreach ($paths as $path) {
            self::assertFileExists($this->uploadDir.'/'.$path);
        }
    }

    public function testExtensionComesFromTheContentNotFromTheFileName(): void
    {
        $car = $this->car();

        // A PNG renamed "shell.php" must never be saved as a .php file in public/.
        $this->uploader->attach($car, $this->png('shell.php'));

        self::assertStringEndsWith('.png', $car->getCoverImage());
    }

    private function car(string $brand = 'Peugeot', string $model = '208'): Car
    {
        return (new Car())->setBrand($brand)->setModel($model);
    }

    private function png(string $clientName): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'car');
        file_put_contents($path, base64_decode(self::PNG_1PX));

        return new UploadedFile($path, $clientName, null, null, true);
    }
}
