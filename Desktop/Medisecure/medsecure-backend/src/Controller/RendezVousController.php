<?php

namespace App\Controller;

use App\Entity\RendezVous;
use App\Form\RendezVousType;
use App\Repository\RendezVousRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Repository\ServiceRepository;

#[Route('/admin/rendez-vous')]
#[IsGranted('ROLE_ADMIN')]
final class RendezVousController extends AbstractController
{
   #[Route(name: 'app_rendez_vous_index', methods: ['GET'])]
public function index(
    Request $request,
    RendezVousRepository $rendezVousRepository,
    ServiceRepository $serviceRepository
): Response {
    $email = mb_substr(trim($request->query->getString('email')), 0, 100);
    $statut = $request->query->getString('statut');
    if (!in_array($statut, ['en attente', 'confirmé', 'annulé'], true)) {
        $statut = '';
    }
    $serviceId = $request->query->getInt('service', 0);
    $date = $request->query->getString('date');

    $rendezVous = $rendezVousRepository->rechercher(
        $email !== '' ? $email : null,
        $statut !== '' ? $statut : null,
        $serviceId > 0 ? $serviceId : null,
        $date !== '' ? $date : null
    );

    return $this->render('rendez_vous/index.html.twig', [
        'rendez_vouses' => $rendezVous,
        'services' => $serviceRepository->findAll(),
        'filtres' => [
            'email' => $email,
            'statut' => $statut,
            'service' => $serviceId > 0 ? (string) $serviceId : '',
            'date' => $date,
        ],
    ]);
}

    #[Route('/new', name: 'app_rendez_vous_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, RendezVousRepository $rendezVousRepository): Response
    {
        $rendezVou = new RendezVous();
        $form = $this->createForm(RendezVousType::class, $rendezVou);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($rendezVou->getStatut() !== 'annulé'
                && $rendezVou->getCreneau() !== null
                && $rendezVousRepository->isCreneauTaken($rendezVou->getCreneau())
            ) {
                $this->addFlash('error', 'Ce créneau est déjà réservé par un autre rendez-vous actif.');

                return $this->render('rendez_vous/new.html.twig', [
                    'rendez_vou' => $rendezVou,
                    'form' => $form,
                ]);
            }

            $entityManager->persist($rendezVou);
            $entityManager->flush();

            return $this->redirectToRoute('app_rendez_vous_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('rendez_vous/new.html.twig', [
            'rendez_vou' => $rendezVou,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_rendez_vous_show', methods: ['GET'])]
    public function show(RendezVous $rendezVou): Response
    {
        return $this->render('rendez_vous/show.html.twig', [
            'rendez_vou' => $rendezVou,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_rendez_vous_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, RendezVous $rendezVou, EntityManagerInterface $entityManager, RendezVousRepository $rendezVousRepository): Response
    {
        $form = $this->createForm(RendezVousType::class, $rendezVou);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($rendezVou->getStatut() !== 'annulé'
                && $rendezVou->getCreneau() !== null
                && $rendezVousRepository->isCreneauTaken($rendezVou->getCreneau(), $rendezVou->getId())
            ) {
                $this->addFlash('error', 'Ce créneau est déjà réservé par un autre rendez-vous actif.');

                return $this->render('rendez_vous/edit.html.twig', [
                    'rendez_vou' => $rendezVou,
                    'form' => $form,
                ]);
            }

            $entityManager->flush();

            return $this->redirectToRoute('app_rendez_vous_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('rendez_vous/edit.html.twig', [
            'rendez_vou' => $rendezVou,
            'form' => $form,
        ]);
    }

    
#[Route('/{id}', name: 'app_rendez_vous_delete', methods: ['POST'])]
public function delete(
    Request $request,
    RendezVous $rendezVou,
    EntityManagerInterface $entityManager
): Response {
    if (!$this->isCsrfTokenValid(
        'delete'.$rendezVou->getId(),
        $request->getPayload()->getString('_token')
    )) {
        throw $this->createAccessDeniedException('Jeton CSRF invalide.');
    }

    $entityManager->remove($rendezVou);
    $entityManager->flush();

    return $this->redirectToRoute(
        'app_rendez_vous_index',
        [],
        Response::HTTP_SEE_OTHER
    );
}

}
