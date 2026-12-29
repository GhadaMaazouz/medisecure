<?php

namespace App\Controller;

use App\Entity\Creneau;
use App\Entity\RendezVous;
use App\Entity\User;
use App\Form\MedecinCreneauType;
use App\Repository\CreneauRepository;
use App\Repository\RendezVousRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/medecin')]
#[IsGranted('ROLE_MEDECIN')]
final class MedecinEspaceController extends AbstractController
{
    private function medecinConnecte(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function nomMedecin(User $medecin): string
    {
        return trim(sprintf(
            'Dr. %s %s',
            $medecin->getPrenom() ?? '',
            $medecin->getNom() ?? ''
        ));
    }

    #[Route('', name: 'app_medecin', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $medecin = $this->medecinConnecte();

        $rendezVous = $em->getRepository(RendezVous::class)
            ->createQueryBuilder('r')
            ->join('r.creneau', 'c')
            ->leftJoin('r.patient', 'p')
            ->leftJoin('r.service', 's')
            ->addSelect('c', 'p', 's')
            ->andWhere('c.medecinUser = :medecin')
            ->setParameter('medecin', $medecin)
            ->orderBy('c.debut', 'ASC')
            ->getQuery()
            ->getResult();

        $creneaux = $em->getRepository(Creneau::class)->findBy(
            ['medecinUser' => $medecin],
            ['debut' => 'ASC']
        );

        $stats = [
            'Total rendez-vous' => count($rendezVous),
            'En attente' => 0,
            'Confirmés' => 0,
            'Annulés' => 0,
            'Mes créneaux' => count($creneaux),
        ];

        foreach ($rendezVous as $rdv) {
            if ($rdv->getStatut() === 'en attente') {
                $stats['En attente']++;
            } elseif ($rdv->getStatut() === 'confirmé') {
                $stats['Confirmés']++;
            } elseif ($rdv->getStatut() === 'annulé') {
                $stats['Annulés']++;
            }
        }

        return $this->render('medecin/dashboard.html.twig', [
            'medecin' => $medecin,
            'rendezVous' => $rendezVous,
            'creneaux' => $creneaux,
            'stats' => $stats,
        ]);
    }

    #[Route(
        '/creneaux/nouveau',
        name: 'app_medecin_creneau_new',
        methods: ['GET', 'POST']
    )]
    public function newCreneau(
        Request $request,
        EntityManagerInterface $em,
        CreneauRepository $creneauRepository
    ): Response {
        $medecin = $this->medecinConnecte();

        $creneau = new Creneau();
        $creneau->setMedecinUser($medecin);
        $creneau->setMedecin($this->nomMedecin($medecin));

        $form = $this->createForm(MedecinCreneauType::class, $creneau);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $creneau->setMedecinUser($medecin);
            $creneau->setMedecin($this->nomMedecin($medecin));

            if ($creneauRepository->hasOverlap($creneau)) {
                $this->addFlash(
                    'error',
                    'Ce créneau chevauche un autre de vos créneaux.'
                );

                return $this->render('medecin/creneau_form.html.twig', [
                    'form' => $form,
                    'titre' => 'Ajouter un créneau',
                ]);
            }

            $em->persist($creneau);
            $em->flush();

            $this->addFlash('success', 'Votre créneau a été créé.');

            return $this->redirectToRoute('app_medecin');
        }

        return $this->render('medecin/creneau_form.html.twig', [
            'form' => $form,
            'titre' => 'Ajouter un créneau',
        ]);
    }

    #[Route(
        '/creneaux/{id}/modifier',
        name: 'app_medecin_creneau_edit',
        methods: ['GET', 'POST']
    )]
    public function editCreneau(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        CreneauRepository $creneauRepository
    ): Response {
        $medecin = $this->medecinConnecte();

        $creneau = $creneauRepository->findOneBy([
            'id' => $id,
            'medecinUser' => $medecin,
        ]);

        if (!$creneau) {
            throw $this->createNotFoundException('Créneau introuvable.');
        }

        $debutInitial = $creneau->getDebut()->format('Y-m-d H:i:s');
        $finInitial = $creneau->getFin()->format('Y-m-d H:i:s');

        $form = $this->createForm(MedecinCreneauType::class, $creneau);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $debutModifie = $creneau->getDebut()->format('Y-m-d H:i:s');
            $finModifie = $creneau->getFin()->format('Y-m-d H:i:s');

            $horairesModifies =
                $debutInitial !== $debutModifie
                || $finInitial !== $finModifie;

            $nombreRdv = $em->getRepository(RendezVous::class)->count([
                'creneau' => $creneau,
            ]);

            if ($nombreRdv > 0 && $horairesModifies) {
                $em->refresh($creneau);

                $this->addFlash(
                    'error',
                    'Modification impossible : ce créneau possède déjà des rendez-vous associés.'
                );

                return $this->redirectToRoute('app_medecin');
            }

            if ($creneauRepository->hasOverlap($creneau)) {
                $em->refresh($creneau);

                $this->addFlash(
                    'error',
                    'Ce créneau chevauche un autre de vos créneaux.'
                );

                return $this->redirectToRoute('app_medecin');
            }

            $creneau->setMedecinUser($medecin);
            $creneau->setMedecin($this->nomMedecin($medecin));

            $em->flush();

            $this->addFlash('success', 'Votre créneau a été modifié.');

            return $this->redirectToRoute('app_medecin');
        }

        return $this->render('medecin/creneau_form.html.twig', [
            'form' => $form,
            'titre' => 'Modifier un créneau',
        ]);
    }

    #[Route(
        '/creneaux/{id}/supprimer',
        name: 'app_medecin_creneau_delete',
        methods: ['POST']
    )]
    public function deleteCreneau(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        CreneauRepository $creneauRepository
    ): Response {
        $medecin = $this->medecinConnecte();

        $creneau = $creneauRepository->findOneBy([
            'id' => $id,
            'medecinUser' => $medecin,
        ]);

        if (!$creneau) {
            throw $this->createNotFoundException('Créneau introuvable.');
        }

        if (!$this->isCsrfTokenValid(
            'delete_medecin_creneau_'.$creneau->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $nombreRdv = $em->getRepository(RendezVous::class)->count([
            'creneau' => $creneau,
        ]);

        if ($nombreRdv > 0) {
            $this->addFlash(
                'error',
                'Suppression impossible : ce créneau possède des rendez-vous associés.'
            );

            return $this->redirectToRoute('app_medecin');
        }

        $em->remove($creneau);
        $em->flush();

        $this->addFlash('success', 'Votre créneau a été supprimé.');

        return $this->redirectToRoute('app_medecin');
    }

    #[Route(
        '/rendez-vous/{id}/statut',
        name: 'app_medecin_rdv_statut',
        methods: ['POST']
    )]
    public function changerStatut(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        RendezVousRepository $rendezVousRepository
    ): Response {
        $medecin = $this->medecinConnecte();

        $rdv = $em->getRepository(RendezVous::class)
            ->createQueryBuilder('r')
            ->join('r.creneau', 'c')
            ->andWhere('r.id = :id')
            ->andWhere('c.medecinUser = :medecin')
            ->setParameter('id', $id)
            ->setParameter('medecin', $medecin)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$rdv) {
            throw $this->createNotFoundException('Rendez-vous introuvable.');
        }

        if (!$this->isCsrfTokenValid(
            'statut_medecin_rdv_'.$rdv->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $nouveauStatut = $request->request->get('statut');

        if (!in_array($nouveauStatut, ['confirmé', 'annulé'], true)) {
            throw $this->createAccessDeniedException('Statut non autorisé.');
        }

        $creneauId = $rdv->getCreneau()->getId();

        $erreur = $em->wrapInTransaction(
            function () use (
                $em,
                $rendezVousRepository,
                $id,
                $creneauId,
                $medecin,
                $nouveauStatut
            ): ?string {
                // Verrouillage du créneau en premier.
                $creneauVerrouille = $em->find(
                    Creneau::class,
                    $creneauId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if ($creneauVerrouille === null) {
                    return 'Ce créneau n\'existe plus.';
                }

                // Verrouillage du rendez-vous ensuite.
                $rdvVerrouille = $em->find(
                    RendezVous::class,
                    $id,
                    LockMode::PESSIMISTIC_WRITE
                );

                if ($rdvVerrouille === null) {
                    return 'Rendez-vous introuvable.';
                }

                if (
                    $rdvVerrouille->getCreneau()->getId()
                    !== $creneauVerrouille->getId()
                ) {
                    return 'Le créneau de ce rendez-vous a changé. Rechargez la page.';
                }

                if (
                    $creneauVerrouille->getMedecinUser()?->getId()
                    !== $medecin->getId()
                ) {
                    return 'Vous ne pouvez pas modifier ce rendez-vous.';
                }

                if (
                    $rdvVerrouille->getStatut() === 'annulé'
                    && $nouveauStatut !== 'annulé'
                ) {
                    return 'Un rendez-vous annulé ne peut pas être confirmé à nouveau.';
                }

                if (
                    $nouveauStatut === 'confirmé'
                    && $rendezVousRepository->isCreneauTaken(
                        $creneauVerrouille,
                        $rdvVerrouille->getId()
                    )
                ) {
                    return 'Ce créneau est déjà occupé par un autre rendez-vous actif.';
                }

                $rdvVerrouille->setStatut($nouveauStatut);
                $em->flush();

                return null;
            }
        );

        if ($erreur !== null) {
            $this->addFlash('error', $erreur);
        } else {
            $this->addFlash(
                'success',
                'Le statut du rendez-vous a été mis à jour.'
            );
        }

        return $this->redirectToRoute('app_medecin');
    }
}
