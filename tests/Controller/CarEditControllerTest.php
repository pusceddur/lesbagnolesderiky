<?php

namespace App\Tests\Controller;

use App\Entity\Car;
use App\Entity\CarImage;
use App\Enum\Fuel;
use App\Enum\Transmission;
use App\Tests\Support\CreatesUsers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Form;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Editing and deleting an ad. The test car mixes photos uploaded through the site
 * (testmarque-xyz/<hex>.png, deletable) and a fixture photo shared with other cars
 * (peugeot-208/1.webp, versioned in git: must never be deleted from disk).
 */
final class CarEditControllerTest extends WebTestCase
{
    use CreatesUsers;

    /** Smallest valid PNG (1×1 px). */
    private const PNG_1PX = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private const COVER = 'testmarque-xyz/aaaaaaaaaaaaaaaa.png';
    private const UPLOADED_PHOTO = 'testmarque-xyz/bbbbbbbbbbbbbbbb.png';
    private const FIXTURE_PHOTO = 'peugeot-208/1.webp';

    private KernelBrowser $client;
    private string $uploadDir;
    private Car $car;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->uploadDir = static::getContainer()->getParameter('kernel.project_dir').'/public/uploads/cars';

        $em = $this->em();
        $em->createQuery('DELETE FROM '.CarImage::class)->execute();
        $em->createQuery('DELETE FROM '.Car::class)->execute();
        $this->deleteAllUsers();

        self::assertFileExists($this->uploadDir.'/'.self::FIXTURE_PHOTO, 'precondition: fixture photo present');
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->uploadDir.'/'.self::COVER, base64_decode(self::PNG_1PX));
        $filesystem->dumpFile($this->uploadDir.'/'.self::UPLOADED_PHOTO, base64_decode(self::PNG_1PX));

        $this->car = (new Car())
            ->setBrand('Testmarque')->setModel('XYZ')
            ->setKilometers(68000)->setPrice(15900)->setOwners(2)->setEngineSize(1499)->setPower(130)
            ->setFuel(Fuel::Diesel)->setTransmission(Transmission::Manuelle)
            ->setRegistrationDate(new \DateTime('2020-03-10'))
            ->setDescription('Très bon état.')->setOptions('GPS, Radar de recul')
            ->setCoverImage(self::COVER)
            ->addImage((new CarImage())->setImagePath(self::COVER))
            ->addImage((new CarImage())->setImagePath(self::UPLOADED_PHOTO))
            ->addImage((new CarImage())->setImagePath(self::FIXTURE_PHOTO));
        $em->persist($this->car);
        $em->flush();
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->uploadDir.'/testmarque-xyz');
        parent::tearDown();
    }

    public function testAnonymousVisitorIsSentToTheLoginPage(): void
    {
        $this->client->request('GET', $this->editUrl());

        self::assertResponseRedirects('/connexion');
    }

    public function testEditLinkIsShownToAdminsOnly(): void
    {
        $this->client->request('GET', '/voitures/'.$this->car->getId());
        self::assertSelectorNotExists('.car-detail__edit');

        $this->loginAsAdmin();
        $this->client->request('GET', '/voitures/'.$this->car->getId());
        self::assertSelectorExists(sprintf('.car-detail__edit[href="%s"]', $this->editUrl()));
    }

    public function testFormIsPrefilledAndTheCoverIsOptional(): void
    {
        $this->loginAsAdmin();

        $crawler = $this->client->request('GET', $this->editUrl());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', "Modifier l'annonce Testmarque XYZ");
        self::assertInputValueSame('car[brand]', 'Testmarque');
        self::assertInputValueSame('car[price]', '15900');
        self::assertNull($crawler->filter('input[name="car[cover]"]')->attr('required'));
        self::assertSelectorExists(sprintf('.car-form__current-cover img[src="/uploads/cars/%s"]', self::COVER));
        // One "Supprimer" checkbox per photo, except the current cover.
        self::assertCount(2, $crawler->filter('input[type=checkbox][name="car[removedImages][]"]'));
    }

    public function testChangesAreSaved(): void
    {
        $this->loginAsAdmin();
        $form = $this->editForm(['car[price]' => '14500', 'car[kilometers]' => '70250']);

        $this->client->submit($form);

        self::assertResponseRedirects('/voitures/'.$this->car->getId(), 303);
        $car = $this->reloadCar();
        self::assertSame(14500, $car->getPrice());
        self::assertSame(70250, $car->getKilometers());
        self::assertSame(self::COVER, $car->getCoverImage(), 'no new cover sent: the current one is kept');
        self::assertCount(3, $car->getImages());

        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash--success', "L'annonce Testmarque XYZ a été modifiée.");
        self::assertSelectorTextContains('.car-detail__price', '14 500 €');
    }

    public function testRemovingPhotosDeletesOnlyTheUploadedFiles(): void
    {
        $this->loginAsAdmin();
        $form = $this->editForm();
        $this->tickPhoto($form, self::UPLOADED_PHOTO);
        $this->tickPhoto($form, self::FIXTURE_PHOTO);

        $this->client->submit($form);

        self::assertResponseRedirects('/voitures/'.$this->car->getId(), 303);
        self::assertSame([self::COVER], $this->imagePaths($this->reloadCar()));
        self::assertFileDoesNotExist($this->uploadDir.'/'.self::UPLOADED_PHOTO);
        self::assertFileExists($this->uploadDir.'/'.self::FIXTURE_PHOTO, 'shared fixture photo kept on disk');
    }

    public function testNewCoverReplacesTheCoverAndTheOldOneStaysInTheGallery(): void
    {
        $this->loginAsAdmin();
        $form = $this->editForm();
        $form['car[cover]']->upload($this->png());

        $this->client->submit($form);

        $car = $this->reloadCar();
        self::assertMatchesRegularExpression('#^testmarque-xyz/[0-9a-f]{16}\.png$#', $car->getCoverImage());
        self::assertNotSame(self::COVER, $car->getCoverImage());
        self::assertContains(self::COVER, $this->imagePaths($car));
        self::assertCount(4, $car->getImages());
    }

    public function testInvalidChangesAreNotSaved(): void
    {
        $this->loginAsAdmin();
        $form = $this->editForm(['car[price]' => '0', 'car[brand]' => '']);

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('h1', "Modifier l'annonce Testmarque XYZ");
        self::assertSelectorTextContains('.car-form', 'Cette valeur doit être strictement positive.');
        $car = $this->reloadCar();
        self::assertSame(15900, $car->getPrice());
        self::assertSame('Testmarque', $car->getBrand());
    }

    public function testAdminDeletesTheAd(): void
    {
        $this->loginAsAdmin();
        $crawler = $this->client->request('GET', $this->editUrl());

        $this->client->submit($crawler->selectButton("Supprimer l'annonce")->form());

        self::assertResponseRedirects('/voitures', 303);
        self::assertNull($this->reloadCar());
        self::assertSame(0, $this->em()->getRepository(CarImage::class)->count([]));
        self::assertDirectoryDoesNotExist($this->uploadDir.'/testmarque-xyz', 'uploaded photos deleted');
        self::assertFileExists($this->uploadDir.'/'.self::FIXTURE_PHOTO, 'shared fixture photo kept on disk');

        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash--success', "L'annonce Testmarque XYZ a été supprimée.");
    }

    public function testDeleteWithoutAValidTokenDoesNothing(): void
    {
        $this->loginAsAdmin();

        $this->client->request('POST', $this->deleteUrl(), ['_token' => 'forged']);

        // InvalidCsrfTokenException is an authentication error: Symfony sends to the login page.
        self::assertResponseRedirects('http://localhost/connexion');
        self::assertNotNull($this->reloadCar());
        self::assertFileExists($this->uploadDir.'/'.self::COVER);
    }

    public function testAnonymousVisitorCannotDelete(): void
    {
        $this->client->request('POST', $this->deleteUrl());

        self::assertResponseRedirects('/connexion');
        self::assertNotNull($this->reloadCar());
    }

    public function testDeleteIsPostOnly(): void
    {
        $this->loginAsAdmin();

        $this->client->request('GET', $this->deleteUrl());

        self::assertResponseStatusCodeSame(405);
        self::assertNotNull($this->reloadCar());
    }

    private function loginAsAdmin(): void
    {
        $this->client->loginUser($this->createUser());
    }

    /** @param array<string, string> $values */
    private function editForm(array $values = []): Form
    {
        $crawler = $this->client->request('GET', $this->editUrl());

        return $crawler->selectButton('Enregistrer les modifications')->form($values);
    }

    private function tickPhoto(Form $form, string $path): void
    {
        $id = (string) $this->em()->getRepository(CarImage::class)->findOneBy(['imagePath' => $path, 'car' => $this->car->getId()])->getId();

        foreach ($form['car[removedImages]'] as $checkbox) {
            if (\in_array($id, $checkbox->availableOptionValues(), true)) {
                $checkbox->tick();

                return;
            }
        }

        self::fail(sprintf('No "Supprimer" checkbox for %s.', $path));
    }

    private function reloadCar(): ?Car
    {
        $em = $this->em();
        $em->clear(); // forget cached objects: read what the request really saved

        return $em->find(Car::class, $this->car->getId());
    }

    /** @return list<string> */
    private function imagePaths(Car $car): array
    {
        return array_values($car->getImages()->map(static fn (CarImage $image) => $image->getImagePath())->toArray());
    }

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    private function editUrl(): string
    {
        return '/voitures/'.$this->car->getId().'/modifier';
    }

    private function deleteUrl(): string
    {
        return '/voitures/'.$this->car->getId().'/supprimer';
    }

    private function png(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'car');
        file_put_contents($path, base64_decode(self::PNG_1PX));

        return $path;
    }
}
