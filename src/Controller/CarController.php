<?php

namespace App\Controller;

use App\Entity\Car;
use App\Form\CarFilterType;
use App\Model\CarFilter;
use App\Repository\CarRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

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

    #[Route('/voitures/{id}', name: 'app_car_show', requirements: ['id' => '\d+'])]
    public function show(Car $car): Response
    {
        return $this->render('car/show.html.twig', [
            'car' => $car,
        ]);
    }
}
