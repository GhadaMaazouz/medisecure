<?php

namespace App\Controller;

use App\Repository\ServiceRepository;
use App\Repository\SpecialiteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(SpecialiteRepository $specialiteRepository, ServiceRepository $serviceRepository): Response
    {
        return $this->render('home/index.html.twig', [
            'specialites' => $specialiteRepository->findBy([], ['nom' => 'ASC'], 6),
            'services' => $serviceRepository->findBy([], ['id' => 'DESC'], 6),
            'specialitesCount' => $specialiteRepository->count([]),
            'servicesCount' => $serviceRepository->count([]),
        ]);
    }
}
