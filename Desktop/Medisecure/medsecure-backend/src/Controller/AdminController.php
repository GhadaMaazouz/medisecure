<?php

namespace App\Controller;

use App\Entity\RendezVous;
use App\Entity\Service;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $rdv = $em->getRepository(RendezVous::class);

        $users = $em->getRepository(User::class)->findAll();

        // Seuls les utilisateurs ayant ROLE_USER sont considérés comme patients.
        $patients = array_filter(
            $users,
            fn (User $user) => in_array('ROLE_USER', $user->getRoles(), true)
                && !in_array('ROLE_ADMIN', $user->getRoles(), true)
                && !in_array('ROLE_MEDECIN', $user->getRoles(), true)
        );

        $medecins = array_filter(
            $users,
            fn (User $user) => in_array('ROLE_MEDECIN', $user->getRoles(), true)
        );

        return $this->render('admin/index.html.twig', [
            'stats' => [
                'Patients' => count($patients),
                'Médecins' => count($medecins),
                'Services' => $em->getRepository(Service::class)->count([]),
                'En attente' => $rdv->count(['statut' => 'en attente']),
                'Confirmés' => $rdv->count(['statut' => 'confirmé']),
                'Annulés' => $rdv->count(['statut' => 'annulé']),
            ],
            'patients' => $patients,
        ]);
    }

    #[Route('/admin/patient/{id}', name: 'app_admin_patient', methods: ['GET'])]
    public function patient(
        User $patient,
        EntityManagerInterface $em
    ): Response {
        // Empêche l'affichage d'un compte médecin ou administrateur comme patient.
        if (
            !in_array('ROLE_USER', $patient->getRoles(), true)
            || in_array('ROLE_ADMIN', $patient->getRoles(), true)
            || in_array('ROLE_MEDECIN', $patient->getRoles(), true)
        ) {
            throw $this->createNotFoundException('Patient introuvable.');
        }

        $liste = $em->getRepository(RendezVous::class)->findBy(
            ['patient' => $patient],
            ['id' => 'DESC']
        );

        $stats = [
            'total' => count($liste),
            'confirmes' => count(array_filter(
                $liste,
                fn ($r) => $r->getStatut() === 'confirmé'
            )),
            'annules' => count(array_filter(
                $liste,
                fn ($r) => $r->getStatut() === 'annulé'
            )),
            'attente' => count(array_filter(
                $liste,
                fn ($r) => $r->getStatut() === 'en attente'
            )),
        ];

        return $this->render('admin/patient.html.twig', [
            'patient' => $patient,
            'liste' => $liste,
            'stats' => $stats,
        ]);
    }
}
