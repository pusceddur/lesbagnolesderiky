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
 * The "add a car" page, driven like a visitor would: open the page, fill the form,
 * attach photos, submit. Logged in as an admin unless the test says otherwise.
 */
final class CarNewControllerTest extends WebTestCase
{
    use CreatesUsers;

    /** Smallest valid PNG (1×1 px). */
    private const PNG_1PX = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    /** Brand/model that cannot clash with real photos: uploads land in public/uploads/cars/testmarque-xyz/. */
    private const BRAND = 'Testmarque';
    private const MODEL = 'XYZ';

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private string $uploadFolder;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->uploadFolder = static::getContainer()->getParameter('kernel.project_dir').'/public/uploads/cars/testmarque-xyz';

        $this->em->createQuery('DELETE FROM '.CarImage::class)->execute();
        $this->em->createQuery('DELETE FROM '.Car::class)->execute();
        $this->deleteAllUsers();
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->uploadFolder);
        parent::tearDown();
    }

    public function testAnonymousVisitorIsSentToTheLoginPage(): void
    {
        $this->client->request('GET', '/voitures/ajouter');

        self::assertResponseRedirects('/connexion');
    }

    public function testAnonymousPostSavesNothing(): void
    {
        $this->client->request('POST', '/voitures/ajouter', ['car' => ['brand' => self::BRAND]]);

        self::assertResponseRedirects('/connexion');
        self::assertSame(0, $this->em->getRepository(Car::class)->count([]));
    }

    public function testUserWithoutAdminRoleIsForbidden(): void
    {
        $this->client->loginUser($this->createUser('client@test.fr', roles: []));

        $this->client->request('GET', '/voitures/ajouter');

        self::assertResponseStatusCodeSame(403);
    }

    public function testPageShowsAnUploadForm(): void
    {
        $this->loginAsAdmin();

        $crawler = $this->client->request('GET', '/voitures/ajouter');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Ajouter une voiture');
        self::assertSame('multipart/form-data', $crawler->filter('form')->attr('enctype'));
        self::assertCount(1, $crawler->filter('input[type=file][name="car[cover]"]'));
        self::assertCount(1, $crawler->filter('input[type=file][name="car[gallery][]"][multiple]'));
    }

    public function testBrowserAcceptsAnyWholePriceAndMileage(): void
    {
        $this->loginAsAdmin();

        $crawler = $this->client->request('GET', '/voitures/ajouter');

        // A "step" attribute makes the browser refuse values like 10 000 € or 42 350 km.
        foreach (['car[price]', 'car[kilometers]'] as $name) {
            self::assertNull($crawler->filter(sprintf('input[name="%s"]', $name))->attr('step'), $name);
        }
    }

    public function testValidSubmissionSavesTheCarAndItsPhotos(): void
    {
        $this->loginAsAdmin();

        $form = $this->filledForm();
        $form['car[cover]']->upload($this->png());
        $form['car[gallery]'][0]->upload($this->png());

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(303);
        $car = $this->em->getRepository(Car::class)->findOneBy(['brand' => self::BRAND]);
        self::assertNotNull($car, 'the car is saved');
        self::assertResponseRedirects('/voitures/'.$car->getId());

        self::assertSame(15900, $car->getPrice());
        self::assertSame(Fuel::Diesel, $car->getFuel());
        self::assertSame('GPS, Radar de recul', $car->getOptions());
        self::assertCount(2, $car->getImages(), 'cover + 1 gallery photo');
        self::assertStringStartsWith('testmarque-xyz/', $car->getCoverImage());
        self::assertFileExists($this->uploadFolder.'/'.basename($car->getCoverImage()));

        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash--success', 'La Testmarque XYZ a été ajoutée au showroom.');
        self::assertSelectorTextContains('h1', 'Testmarque XYZ');
        self::assertSelectorCount(2, '.car-gallery__thumb');
    }

    public function testEmptyFieldsShowErrorsInsteadOfCrashing(): void
    {
        $this->loginAsAdmin();
        // What a browser ignoring "required" (or a hand-made request) would send.
        $form = $this->filledForm(array_fill_keys(
            ['car[brand]', 'car[model]', 'car[registrationDate]', 'car[kilometers]', 'car[price]', 'car[owners]', 'car[engineSize]', 'car[power]', 'car[description]', 'car[options]'],
            '',
        ));

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.car-form', 'Cette valeur ne doit pas être vide.');
        self::assertSame(0, $this->em->getRepository(Car::class)->count([]));
    }

    public function testInvalidSubmissionShowsErrorsAndSavesNothing(): void
    {
        $this->loginAsAdmin();

        $form = $this->filledForm(['car[price]' => '0']); // and no cover photo

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.car-form', 'Cette valeur doit être strictement positive.');
        self::assertSelectorTextContains('.car-form', 'Ajoutez une photo de couverture.');
        self::assertSame(0, $this->em->getRepository(Car::class)->count([]));
        self::assertDirectoryDoesNotExist($this->uploadFolder);
    }

    private function loginAsAdmin(): void
    {
        $this->client->loginUser($this->createUser());
    }

    /** @param array<string, string> $overrides */
    private function filledForm(array $overrides = []): Form
    {
        $crawler = $this->client->request('GET', '/voitures/ajouter');

        return $crawler->selectButton('Ajouter la voiture')->form($overrides + [
            'car[brand]' => self::BRAND,
            'car[model]' => self::MODEL,
            'car[registrationDate]' => '2020-03-10',
            'car[kilometers]' => '68000',
            'car[price]' => '15900',
            'car[owners]' => '2',
            'car[fuel]' => Fuel::Diesel->value,
            'car[transmission]' => Transmission::Manuelle->value,
            'car[engineSize]' => '1499',
            'car[power]' => '130',
            'car[description]' => 'Très bon état, carnet d\'entretien à jour.',
            'car[options]' => 'GPS,Radar de recul',
        ]);
    }

    private function png(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'car');
        file_put_contents($path, base64_decode(self::PNG_1PX));

        return $path;
    }
}
