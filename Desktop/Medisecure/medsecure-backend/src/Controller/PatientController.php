<?php

namespace App\Controller;

use App\Entity\Creneau;
use App\Entity\RendezVous;
use App\Entity\Service;
use App\Entity\Specialite;
use App\Repository\RendezVousRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PatientController extends AbstractController
{
    /**
     * Vérifie que l'utilisateur est bien un patient.
     */
    private function verifierAccesPatient(): void
    {
        if (
            $this->isGranted('ROLE_ADMIN')
            || $this->isGranted('ROLE_MEDECIN')
            || !$this->isGranted('ROLE_USER')
        ) {
            throw $this->createAccessDeniedException(
                'Cette fonctionnalité est réservée aux patients.'
            );
        }
    }

    /**
     * Liste des services avec recherche et filtre par spécialité.
     */
    #[Route('/services', name: 'app_services', methods: ['GET'])]
    public function services(
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $q = mb_substr(
            trim($request->query->getString('q')),
            0,
            100
        );

        $qSearch = str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            $q
        );

        $choix = $request->query->getInt('specialite', 0);

        $qb = $em->getRepository(Service::class)
            ->createQueryBuilder('s')
            ->andWhere('s.nom LIKE :q')
            ->setParameter('q', '%'.$qSearch.'%');

        if ($choix > 0) {
            $qb->andWhere('s.specialite = :sp')
                ->setParameter('sp', $choix);
        }

        return $this->render('reservation/services.html.twig', [
            'services' => $qb->getQuery()->getResult(),
            'specialites' => $em->getRepository(Specialite::class)->findAll(),
            'q' => $q,
            'choix' => $choix,
        ]);
    }

    /**
     * Réservation d'un créneau par un patient.
     */
    #[Route('/reserver/{id}', name: 'app_reserver', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function reserver(
        Service $service,
        Request $request,
        EntityManagerInterface $em,
        RendezVousRepository $rdvRepository
    ): Response {
        $this->verifierAccesPatient();

        $specialite = $service->getSpecialite();

        $rdv = (new RendezVous())
            ->setService($service)
            ->setPatient($this->getUser());

        $form = $this->createFormBuilder($rdv)
            ->add('creneau', EntityType::class, [
                'class' => Creneau::class,
                'label' => 'Créneau',
                'placeholder' => 'Choisir un créneau disponible',

                'choice_label' => function (Creneau $c): string {
                    $medecin = $c->getMedecinUser();

                    $nomMedecin = $medecin
                        ? trim(
                            $medecin->getPrenom().' '.$medecin->getNom()
                        )
                        : $c->getMedecin();

                    return $nomMedecin.' - '.$c->getDebut()->format(
                        'd/m/Y H:i'
                    );
                },

                'query_builder' => function (EntityRepository $r) use ($specialite) {
                    return $r->createQueryBuilder('c')
                        ->innerJoin('c.medecinUser', 'm')
                        ->andWhere('c.debut > :now')
                        ->andWhere('m.specialite = :specialite')
                        ->andWhere('m.roles LIKE :doctorRole')
                        ->andWhere(
                            'c.id NOT IN (
                                SELECT IDENTITY(r.creneau)
                                FROM App\Entity\RendezVous r
                                WHERE r.statut != :annule
                            )'
                        )
                        ->setParameter('now', new \DateTimeImmutable())
                        ->setParameter('specialite', $specialite)
                        ->setParameter('doctorRole', '%ROLE_MEDECIN%')
                        ->setParameter('annule', 'annulé')
                        ->orderBy('c.debut', 'ASC');
                },
            ])
            ->add('motif', null, [
                'required' => false,
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $selectedCreneau = $rdv->getCreneau();
            $patient = $this->getUser();

            $error = $em->wrapInTransaction(
                function () use (
                    $em,
                    $rdvRepository,
                    $rdv,
                    $service,
                    $specialite,
                    $selectedCreneau,
                    $patient
                ): ?string {
                    if (
                        $selectedCreneau === null
                        || $selectedCreneau->getId() === null
                    ) {
                        return 'Créneau invalide.';
                    }

                    // Verrouiller le créneau pour empêcher
                    // deux réservations simultanées.
                    $lockedCreneau = $em->find(
                        Creneau::class,
                        $selectedCreneau->getId(),
                        LockMode::PESSIMISTIC_WRITE
                    );

                    if (
                        $lockedCreneau === null
                        || $lockedCreneau->getDebut() <= new \DateTimeImmutable()
                    ) {
                        return 'Ce créneau n\'est plus disponible.';
                    }

                    // Vérifier le médecin associé.
                    $medecin = $lockedCreneau->getMedecinUser();

                    if (
                        $medecin === null
                        || !in_array(
                            'ROLE_MEDECIN',
                            $medecin->getRoles(),
                            true
                        )
                    ) {
                        return 'Ce créneau n\'est pas associé à un médecin valide.';
                    }

                    // Vérifier la spécialité.
                    $specialiteMedecin = $medecin->getSpecialite();

                    if (
                        $specialite === null
                        || $specialiteMedecin === null
                        || $specialiteMedecin->getId() !== $specialite->getId()
                    ) {
                        return 'Ce médecin ne possède pas la spécialité correspondant au service choisi.';
                    }

                    // Vérifier que le créneau est toujours libre.
                    if ($rdvRepository->isCreneauTaken($lockedCreneau)) {
                        return 'Ce créneau vient déjà d\'être réservé.';
                    }

                    $rdv->setCreneau($lockedCreneau)
                        ->setService($service)
                        ->setPatient($patient)
                        ->setStatut('en attente');

                    $em->persist($rdv);

                    return null;
                }
            );

            if ($error !== null) {
                $this->addFlash('error', $error);

                return $this->render('reservation/reserver.html.twig', [
                    'form' => $form,
                    'service' => $service,
                ]);
            }

            $this->addFlash(
                'success',
                'Rendez-vous enregistré.'
            );

            return $this->redirectToRoute('app_services');
        }

        return $this->render('reservation/reserver.html.twig', [
            'form' => $form,
            'service' => $service,
        ]);
    }

    /**
     * Affiche uniquement les rendez-vous du patient connecté.
     */
    #[Route('/mes-rendez-vous', name: 'app_mes_rdv', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function mesRendezVous(
        EntityManagerInterface $em
    ): Response {
        $this->verifierAccesPatient();

        return $this->render('reservation/mes.html.twig', [
            'liste' => $em->getRepository(RendezVous::class)
                ->findBy(
                    ['patient' => $this->getUser()],
                    ['id' => 'DESC']
                ),
        ]);
    }

    /**
     * Annulation sécurisée d'un rendez-vous par son propriétaire.
     */
    #[Route(
        '/mes-rendez-vous/{id}/annuler',
        name: 'app_annuler_rdv',
        methods: ['POST']
    )]
    #[IsGranted('ROLE_USER')]
    public function annuler(
        RendezVous $rdv,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $this->verifierAccesPatient();

        $patient = $this->getUser();

        // Vérification de propriété et du jeton CSRF.
        if (
            $rdv->getPatient()->getId() !== $patient->getId()
            || !$this->isCsrfTokenValid(
                'annuler'.$rdv->getId(),
                $request->getPayload()->getString('_token')
            )
        ) {
            throw $this->createAccessDeniedException(
                'Vous ne pouvez pas annuler ce rendez-vous.'
            );
        }

        $rdvId = $rdv->getId();
        $creneauId = $rdv->getCreneau()?->getId();
        $patientId = $patient->getId();

        if ($creneauId === null) {
            throw $this->createAccessDeniedException(
                'Le créneau associé à ce rendez-vous est introuvable.'
            );
        }

        // Toujours verrouiller le créneau avant le rendez-vous.
        $result = $em->wrapInTransaction(
            function () use (
                $em,
                $rdvId,
                $creneauId,
                $patientId
            ): string {
                $lockedCreneau = $em->find(
                    Creneau::class,
                    $creneauId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if ($lockedCreneau === null) {
                    return 'not_found';
                }

                $lockedRdv = $em->find(
                    RendezVous::class,
                    $rdvId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if ($lockedRdv === null) {
                    return 'not_found';
                }

                // Revalider les données après acquisition des verrous.
                if (
                    $lockedRdv->getPatient()->getId() !== $patientId
                    || $lockedRdv->getCreneau()->getId() !== $creneauId
                ) {
                    return 'forbidden';
                }

                if ($lockedRdv->getStatut() === 'annulé') {
                    return 'already_cancelled';
                }

                $lockedRdv->setStatut('annulé');

                return 'cancelled';
            }
        );

        if ($result === 'forbidden') {
            throw $this->createAccessDeniedException();
        }

        if ($result === 'not_found') {
            throw $this->createNotFoundException(
                'Le rendez-vous ou son créneau est introuvable.'
            );
        }

        if ($result === 'cancelled') {
            $this->addFlash(
                'success',
                'Rendez-vous annulé avec succès.'
            );
        } elseif ($result === 'already_cancelled') {
            $this->addFlash(
                'info',
                'Ce rendez-vous est déjà annulé.'
            );
        }

        return $this->redirectToRoute('app_mes_rdv');
    }
}
