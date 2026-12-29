<?php

namespace App\Controller;

use App\Entity\Creneau;
use App\Entity\RendezVous;
use App\Form\RendezVousType;
use App\Repository\RendezVousRepository;
use App\Repository\ServiceRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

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

    /**
     * Vérifie que le médecin du créneau possède
     * la même spécialité que le service.
     */
    private function estCompatible(
        RendezVous $rdv,
        Creneau $creneau
    ): bool {
        $medecin = $creneau->getMedecinUser();
        $service = $rdv->getService();

        if ($medecin === null || $service === null) {
            return false;
        }

        if (!in_array('ROLE_MEDECIN', $medecin->getRoles(), true)) {
            return false;
        }

        $specialiteMedecin = $medecin->getSpecialite();
        $specialiteService = $service->getSpecialite();

        return $specialiteMedecin !== null
            && $specialiteService !== null
            && $specialiteMedecin->getId() === $specialiteService->getId();
    }

    #[Route('/new', name: 'app_rendez_vous_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        RendezVousRepository $rendezVousRepository
    ): Response {
        $rendezVou = new RendezVous();

        $form = $this->createForm(RendezVousType::class, $rendezVou);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $selectedCreneau = $rendezVou->getCreneau();

            $error = $entityManager->wrapInTransaction(
                function (EntityManagerInterface $em) use (
                    $rendezVousRepository,
                    $rendezVou,
                    $selectedCreneau
                ): ?string {
                    if (
                        $selectedCreneau === null
                        || $selectedCreneau->getId() === null
                    ) {
                        return 'Veuillez sélectionner un créneau valide.';
                    }

                    $lockedCreneau = $em->find(
                        Creneau::class,
                        $selectedCreneau->getId(),
                        LockMode::PESSIMISTIC_WRITE
                    );

                    if ($lockedCreneau === null) {
                        return 'Ce créneau n\'existe plus.';
                    }

                    if (!$this->estCompatible($rendezVou, $lockedCreneau)) {
                        return 'Le médecin sélectionné ne possède pas la spécialité correspondant au service.';
                    }

                    if (
                        $rendezVou->getStatut() !== 'annulé'
                        && $rendezVousRepository->isCreneauTaken($lockedCreneau)
                    ) {
                        return 'Ce créneau est déjà réservé par un autre rendez-vous actif.';
                    }

                    $rendezVou->setCreneau($lockedCreneau);

                    $em->persist($rendezVou);

                    return null;
                }
            );

            if ($error !== null) {
                $this->addFlash('error', $error);

                return $this->render('rendez_vous/new.html.twig', [
                    'rendez_vou' => $rendezVou,
                    'form' => $form,
                ]);
            }

            $this->addFlash('success', 'Rendez-vous enregistré.');

            return $this->redirectToRoute(
                'app_rendez_vous_index',
                [],
                Response::HTTP_SEE_OTHER
            );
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
    public function edit(
        Request $request,
        RendezVous $rendezVou,
        EntityManagerInterface $entityManager,
        RendezVousRepository $rendezVousRepository
    ): Response {
        // Conserver l'ancien créneau avant que le formulaire
        // ne modifie l'objet RendezVous.
        $ancienCreneauId = $rendezVou->getCreneau()?->getId();

        $form = $this->createForm(RendezVousType::class, $rendezVou);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $selectedCreneau = $rendezVou->getCreneau();
            $nouveauCreneauId = $selectedCreneau?->getId();
            $rendezVousId = $rendezVou->getId();

            $error = $entityManager->wrapInTransaction(
                function (EntityManagerInterface $em) use (
                    $rendezVousRepository,
                    $rendezVou,
                    $ancienCreneauId,
                    $nouveauCreneauId,
                    $rendezVousId
                ): ?string {
                    if (
                        $ancienCreneauId === null
                        || $nouveauCreneauId === null
                    ) {
                        $em->refresh($rendezVou);

                        return 'Créneau invalide.';
                    }

                    /*
                     * Verrouiller les deux créneaux dans l'ordre
                     * croissant de leurs identifiants pour limiter
                     * les risques de deadlock.
                     */
                    $ids = array_unique([
                        $ancienCreneauId,
                        $nouveauCreneauId,
                    ]);

                    sort($ids, SORT_NUMERIC);

                    $creneauxVerrouilles = [];

                    foreach ($ids as $id) {
                        $creneauVerrouille = $em->find(
                            Creneau::class,
                            $id,
                            LockMode::PESSIMISTIC_WRITE
                        );

                        if ($creneauVerrouille === null) {
                            $em->refresh($rendezVou);

                            return 'Un des créneaux sélectionnés n\'existe plus.';
                        }

                        $creneauxVerrouilles[$id] = $creneauVerrouille;
                    }

                    // Verrouiller ensuite le rendez-vous.
                    $rdvVerrouille = $em->find(
                        RendezVous::class,
                        $rendezVousId,
                        LockMode::PESSIMISTIC_WRITE
                    );

                    if ($rdvVerrouille === null) {
                        return 'Ce rendez-vous n\'existe plus.';
                    }

                    $nouveauCreneau = $creneauxVerrouilles[$nouveauCreneauId];

                    if (!$this->estCompatible($rendezVou, $nouveauCreneau)) {
                        $em->refresh($rendezVou);

                        return 'Le médecin sélectionné ne possède pas la spécialité correspondant au service.';
                    }

                    if (
                        $rendezVou->getStatut() !== 'annulé'
                        && $rendezVousRepository->isCreneauTaken(
                            $nouveauCreneau,
                            $rendezVousId
                        )
                    ) {
                        $em->refresh($rendezVou);

                        return 'Ce créneau est déjà réservé par un autre rendez-vous actif.';
                    }

                    $rendezVou->setCreneau($nouveauCreneau);

                    return null;
                }
            );

            if ($error !== null) {
                $this->addFlash('error', $error);

                return $this->render('rendez_vous/edit.html.twig', [
                    'rendez_vou' => $rendezVou,
                    'form' => $form,
                ]);
            }

            $this->addFlash('success', 'Rendez-vous modifié.');

            return $this->redirectToRoute(
                'app_rendez_vous_index',
                [],
                Response::HTTP_SEE_OTHER
            );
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

        $rendezVousId = $rendezVou->getId();
        $creneauId = $rendezVou->getCreneau()?->getId();

        if ($creneauId === null) {
            $this->addFlash('error', 'Ce rendez-vous ne possède pas de créneau valide.');

            return $this->redirectToRoute('app_rendez_vous_index');
        }

        $resultat = $entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use (
                $rendezVousId,
                $creneauId
            ): string {
                // Respecter le même ordre de verrouillage :
                // créneau, puis rendez-vous.
                $creneau = $em->find(
                    Creneau::class,
                    $creneauId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if ($creneau === null) {
                    return 'not_found';
                }

                $rdvVerrouille = $em->find(
                    RendezVous::class,
                    $rendezVousId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if ($rdvVerrouille === null) {
                    return 'not_found';
                }

                if ($rdvVerrouille->getStatut() === 'annulé') {
                    return 'already_cancelled';
                }

                $rdvVerrouille->setStatut('annulé');

                return 'success';
            }
        );

        if ($resultat === 'success') {
            $this->addFlash(
                'success',
                'Rendez-vous annulé. Son historique est conservé.'
            );
        } elseif ($resultat === 'already_cancelled') {
            $this->addFlash('info', 'Ce rendez-vous est déjà annulé.');
        } else {
            $this->addFlash('error', 'Le rendez-vous ou son créneau est introuvable.');
        }

        return $this->redirectToRoute(
            'app_rendez_vous_index',
            [],
            Response::HTTP_SEE_OTHER
        );
    }
}
