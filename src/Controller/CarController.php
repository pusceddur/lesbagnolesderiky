<?php

namespace App\Controller;

use App\Entity\Car;
use App\Form\CarFilterType;
use App\Form\CarType;
use App\Model\CarFilter;
use App\Repository\CarRepository;
use App\Service\CarImageUploader;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CarController extends AbstractController
{
    #[Route('/voitures', name: 'app_car')]
    public function index(Request $request, CarRepository $carRepository): Response
    {
        $form = $this->createForm(CarFilterType::class, new CarFilter(), [
            'brands' => $carRepository->findBrands(),
        ]);
        $form->handleRequest($request);

        $filter = $form->isSubmitted() && $form->isValid() ? $form->getData() : new CarFilter();

        return $this->render('car/index.html.twig', [
            'form' => $form,
            'cars' => $carRepository->findByFilter($filter),
        ]);
    }

    /** Anonymous visitors are sent to the login page by the firewall, other users get a 403. */
    #[Route('/voitures/ajouter', name: 'app_car_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        CarImageUploader $uploader,
        LoggerInterface $logger,
    ): Response {
        $car = new Car();
        $form = $this->createForm(CarType::class, $car);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $uploader->attach($car, $form->get('cover')->getData(), $form->get('gallery')->getData());

                $entityManager->persist($car); // the CarImage rows follow through cascade: ['persist']
                $entityManager->flush();

                $this->addFlash('success', sprintf('La %s %s a été ajoutée au showroom.', $car->getBrand(), $car->getModel()));

                // 303: after a POST, the browser loads the new page with a GET (refresh won't resubmit).
                return $this->redirectToRoute('app_car_show', ['id' => $car->getId()], Response::HTTP_SEE_OTHER);
            } catch (FileException $e) {
                $logger->error('Car photo upload failed.', ['exception' => $e]);
                $form->addError(new FormError("Les photos n'ont pas pu être enregistrées. Veuillez réessayer."));
            }
        }

        // An invalid submitted form is rendered with a 422 status automatically.
        return $this->render('car/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/voitures/{id}', name: 'app_car_show', requirements: ['id' => '\d+'])]
    public function show(Car $car): Response
    {
        return $this->render('car/show.html.twig', [
            'car' => $car,
        ]);
    }
}
