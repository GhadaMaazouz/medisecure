<?php

namespace App\Controller;

use App\Entity\Creneau;
use App\Entity\RendezVous;
use App\Form\CreneauType;
use App\Repository\CreneauRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/creneau')]
#[IsGranted('ROLE_ADMIN')]
class CreneauController extends AbstractController
{
    #[Route('', name: 'app_creneau_index', methods: ['GET'])]
    public function index(CreneauRepository $creneauRepository): Response
    {
        return $this->render('creneau/index.html.twig', [
            'creneaux' => $creneauRepository->findBy([], ['debut' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'app_creneau_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        CreneauRepository $creneauRepository
    ): Response {
        $creneau = new Creneau();

        $form = $this->createForm(CreneauType::class, $creneau);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $medecin = $creneau->getMedecinUser();

            if ($medecin === null) {
                $this->addFlash('danger', 'Veuillez sélectionner un médecin.');

                return $this->redirectToRoute('app_creneau_new');
            }

            $creneau->setMedecin(trim(sprintf(
                'Dr. %s %s',
                $medecin->getPrenom(),
                $medecin->getNom()
            )));

            if ($creneauRepository->hasOverlap($creneau)) {
                $this->addFlash(
                    'danger',
                    'Ce médecin possède déjà un créneau sur cette période.'
                );

                return $this->render('creneau/new.html.twig', [
                    'form' => $form,
                ]);
            }

            $entityManager->persist($creneau);
            $entityManager->flush();

            $this->addFlash('success', 'Le créneau a été ajouté avec succès.');

            return $this->redirectToRoute('app_creneau_index');
        }

        return $this->render('creneau/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_creneau_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Creneau $creneau,
        EntityManagerInterface $entityManager,
        CreneauRepository $creneauRepository
    ): Response {
        // Sauvegarder les anciennes valeurs avant le traitement du formulaire.
        $ancienMedecin = $creneau->getMedecinUser();
        $ancienNomMedecin = (string) $creneau->getMedecin();
        $ancienDebut = $creneau->getDebut();
        $ancienneFin = $creneau->getFin();

        $form = $this->createForm(CreneauType::class, $creneau);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $nouveauMedecin = $creneau->getMedecinUser();

            if ($nouveauMedecin === null) {
                $this->addFlash('danger', 'Veuillez sélectionner un médecin.');

                return $this->redirectToRoute('app_creneau_edit', [
                    'id' => $creneau->getId(),
                ]);
            }

            $nomMedecinSelectionne = trim(sprintf(
                'Dr. %s %s',
                $nouveauMedecin->getPrenom(),
                $nouveauMedecin->getNom()
            ));

            // Détecter un changement de médecin.
            $changementMedecin = $ancienMedecin !== null
                ? $ancienMedecin->getId() !== $nouveauMedecin->getId()
                : trim($ancienNomMedecin) !== $nomMedecinSelectionne;

            // Détecter un changement de date ou d'heure.
            $changementHoraire =
                $ancienDebut != $creneau->getDebut()
                || $ancienneFin != $creneau->getFin();

            $creneauId = $creneau->getId();

            /*
             * Verrouiller le créneau avant de vérifier les rendez-vous.
             * Les réservations qui verrouillent ce même créneau
             * devront attendre la fin de cette transaction.
             */
            $resultat = $entityManager->wrapInTransaction(
                function (EntityManagerInterface $em) use (
                    $creneauId,
                    $changementMedecin,
                    $changementHoraire,
                    $nomMedecinSelectionne,
                    $creneauRepository
                ): string {
                    $creneauVerrouille = $em->find(
                        Creneau::class,
                        $creneauId,
                        LockMode::PESSIMISTIC_WRITE
                    );

                    if ($creneauVerrouille === null) {
                        return 'not_found';
                    }

                    // Compter tous les rendez-vous, même annulés.
                    $nombreRendezVous = (int) $em
                        ->getRepository(RendezVous::class)
                        ->count(['creneau' => $creneauVerrouille]);

                    // Préserver l'historique des rendez-vous existants.
                    if (
                        $nombreRendezVous > 0
                        && ($changementMedecin || $changementHoraire)
                    ) {
                        $em->refresh($creneauVerrouille);

                        return 'has_appointments';
                    }

                    $creneauVerrouille->setMedecin($nomMedecinSelectionne);

                    if ($creneauRepository->hasOverlap($creneauVerrouille)) {
                        $em->refresh($creneauVerrouille);

                        return 'overlap';
                    }

                    return 'success';
                }
            );

            if ($resultat === 'has_appointments') {
                $this->addFlash(
                    'danger',
                    'Modification impossible : ce créneau possède déjà des rendez-vous. Le médecin et les horaires ne peuvent pas être changés.'
                );

                return $this->redirectToRoute('app_creneau_index');
            }

            if ($resultat === 'overlap') {
                $this->addFlash(
                    'danger',
                    'Ce médecin possède déjà un créneau sur cette période.'
                );

                return $this->render('creneau/edit.html.twig', [
                    'creneau' => $creneau,
                    'form' => $form,
                ]);
            }

            if ($resultat === 'not_found') {
                throw $this->createNotFoundException('Créneau introuvable.');
            }

            $this->addFlash('success', 'Le créneau a été modifié avec succès.');

            return $this->redirectToRoute('app_creneau_index');
        }

        return $this->render('creneau/edit.html.twig', [
            'creneau' => $creneau,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_creneau_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Creneau $creneau,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete' . $creneau->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $creneauId = $creneau->getId();

        // Verrouiller le créneau avant de vérifier son historique.
        $peutSupprimer = $entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use ($creneauId): bool {
                $creneauVerrouille = $em->find(
                    Creneau::class,
                    $creneauId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if ($creneauVerrouille === null) {
                    return false;
                }

                $nombreRendezVous = (int) $em
                    ->getRepository(RendezVous::class)
                    ->count(['creneau' => $creneauVerrouille]);

                if ($nombreRendezVous > 0) {
                    return false;
                }

                $em->remove($creneauVerrouille);

                return true;
            }
        );

        if (!$peutSupprimer) {
            $this->addFlash(
                'danger',
                'Impossible de supprimer ce créneau : il possède déjà des rendez-vous ou il a été supprimé.'
            );

            return $this->redirectToRoute('app_creneau_index');
        }

        $this->addFlash('success', 'Le créneau a été supprimé avec succès.');

        return $this->redirectToRoute('app_creneau_index');
    }
}
