<?php

namespace App\Tests\Form;

use App\Entity\Car;
use App\Enum\Fuel;
use App\Enum\Transmission;
use App\Form\CarType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class CarTypeTest extends KernelTestCase
{
    /** Smallest valid PNG (1×1 px), so the test needs no binary fixture nor GD. */
    private const PNG_1PX = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private FormFactoryInterface $formFactory;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $this->formFactory = static::getContainer()->get(FormFactoryInterface::class);
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_filter($this->tempFiles, 'is_file'));
        parent::tearDown();
    }

    public function testValidSubmissionFillsTheCar(): void
    {
        $form = $this->submit($this->validData(), ['cover' => $this->image(), 'gallery' => [$this->image(), $this->image()]]);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));

        $car = $form->getData();
        self::assertInstanceOf(Car::class, $car);
        self::assertSame('Peugeot', $car->getBrand());
        self::assertSame('208', $car->getModel());
        self::assertSame(42300, $car->getKilometers());
        self::assertSame(15900, $car->getPrice());
        self::assertSame(2, $car->getOwners());
        self::assertSame(1199, $car->getEngineSize());
        self::assertSame(100, $car->getPower());
        self::assertSame(Fuel::Essence, $car->getFuel());
        self::assertSame(Transmission::Manuelle, $car->getTransmission());
        self::assertSame('2021-06-15', $car->getRegistrationDate()->format('Y-m-d'));

        // Uploads are not mapped: the controller reads them from the form.
        self::assertNull($car->getCoverImage());
        self::assertInstanceOf(UploadedFile::class, $form->get('cover')->getData());
        self::assertCount(2, $form->get('gallery')->getData());
    }

    public function testOptionsAreNormalizedForTheDetailPage(): void
    {
        $form = $this->submit(['options' => " GPS,Caméra de recul  ,, Radar "] + $this->validData(), ['cover' => $this->image()]);

        self::assertSame('GPS, Caméra de recul, Radar', $form->getData()->getOptions());
    }

    public function testCoverIsRequired(): void
    {
        $form = $this->submit($this->validData());

        self::assertFalse($form->isValid());
        self::assertSame('Ajoutez une photo de couverture.', $form->get('cover')->getErrors()->current()->getMessage());
    }

    public function testCoverMustBeAnImage(): void
    {
        $form = $this->submit($this->validData(), ['cover' => $this->file('not an image', 'notes.txt')]);

        self::assertFalse($form->get('cover')->isValid());
        self::assertSame('Formats acceptés : JPEG, PNG ou WebP.', $form->get('cover')->getErrors()->current()->getMessage());
    }

    public function testCoverOverTwoMegabytesIsRejected(): void
    {
        // The size is checked before the content, so plain bytes are enough.
        $form = $this->submit($this->validData(), ['cover' => $this->file(str_repeat('x', 2_000_001), 'big.png')]);

        self::assertFalse($form->get('cover')->isValid());
        self::assertStringStartsWith('Le fichier est trop volumineux', $form->get('cover')->getErrors()->current()->getMessage());
    }

    public function testGalleryIsLimitedToTenPhotos(): void
    {
        $gallery = array_map(fn () => $this->image(), range(1, 11));
        $form = $this->submit($this->validData(), ['cover' => $this->image(), 'gallery' => $gallery]);

        self::assertFalse($form->get('gallery')->isValid());
    }

    public function testEntityConstraintsShowInFrench(): void
    {
        $form = $this->submit(['price' => '0'] + $this->validData(), ['cover' => $this->image()]);

        self::assertSame('Cette valeur doit être strictement positive.', $form->get('price')->getErrors()->current()->getMessage());
    }

    /**
     * @param array<string, string>                            $data
     * @param array<string, UploadedFile|list<UploadedFile>> $files
     */
    private function submit(array $data, array $files = []): FormInterface
    {
        $form = $this->formFactory->create(CarType::class, null, ['csrf_protection' => false]);
        $form->submit($data + $files);

        return $form;
    }

    /** @return array<string, string> */
    private function validData(): array
    {
        return [
            'brand' => 'Peugeot',
            'model' => '208',
            'registrationDate' => '2021-06-15',
            'kilometers' => '42300',
            'price' => '15900',
            'owners' => '2',
            'fuel' => Fuel::Essence->value,
            'transmission' => Transmission::Manuelle->value,
            'engineSize' => '1199',
            'power' => '100',
            'description' => 'Peugeot 208 de 2021, carnet à jour.',
            'options' => 'GPS, Caméra de recul',
        ];
    }

    private function image(): UploadedFile
    {
        return $this->file(base64_decode(self::PNG_1PX), 'photo.png');
    }

    private function file(string $content, string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'car');
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return new UploadedFile($path, $name, null, null, true);
    }
}
