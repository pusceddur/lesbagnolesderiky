<?php

namespace App\Tests\Entity;

use App\Entity\Car;
use App\Enum\Fuel;
use App\Enum\Transmission;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CarValidationTest extends KernelTestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->validator = static::getContainer()->get(ValidatorInterface::class);
    }

    public function testValidCarHasNoViolations(): void
    {
        self::assertCount(0, $this->validator->validate($this->validCar()));
    }

    public function testElectricCarWithoutEngineSizeIsValid(): void
    {
        $car = $this->validCar()->setFuel(Fuel::Electrique)->setEngineSize(0)->setKilometers(0);

        self::assertCount(0, $this->validator->validate($car));
    }

    public function testCoverImageIsNotRequiredOnTheEntity(): void
    {
        // The controller sets it only after the upload, i.e. after the form is validated.
        self::assertNotContains('coverImage', $this->violatedPaths($this->validator->validate(new Car())));
    }

    public function testEmptyCarReportsEveryRequiredField(): void
    {
        $paths = $this->violatedPaths($this->validator->validate(new Car()));

        foreach (['brand', 'model', 'kilometers', 'price', 'owners', 'engineSize', 'power', 'fuel', 'registrationDate', 'transmission', 'description', 'options'] as $field) {
            self::assertContains($field, $paths, sprintf('"%s" should be required.', $field));
        }
    }

    public function testOutOfRangeValuesAreRejected(): void
    {
        $car = $this->validCar()
            ->setBrand('   ')
            ->setKilometers(-1)
            ->setPrice(0)
            ->setOwners(0)
            ->setEngineSize(-1)
            ->setPower(0)
            ->setRegistrationDate(new \DateTime('+1 day'));

        self::assertEqualsCanonicalizing(
            ['brand', 'kilometers', 'price', 'owners', 'engineSize', 'power', 'registrationDate'],
            $this->violatedPaths($this->validator->validate($car)),
        );
    }

    private function validCar(): Car
    {
        return (new Car())
            ->setBrand('Peugeot')
            ->setModel('208')
            ->setKilometers(42300)
            ->setPrice(15900)
            ->setOwners(1)
            ->setEngineSize(1199)
            ->setPower(100)
            ->setFuel(Fuel::Essence)
            ->setTransmission(Transmission::Manuelle)
            ->setRegistrationDate(new \DateTime('2021-06-15'))
            ->setDescription('Peugeot 208 de 2021, première main.')
            ->setOptions('GPS, Caméra de recul');
    }

    /** @return list<string> */
    private function violatedPaths(ConstraintViolationListInterface $violations): array
    {
        $paths = [];
        foreach ($violations as $violation) {
            $paths[] = $violation->getPropertyPath();
        }

        return array_values(array_unique($paths));
    }
}
