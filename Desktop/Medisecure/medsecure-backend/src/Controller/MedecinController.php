<?php

namespace App\Controller;

use App\Entity\Creneau;
use App\Entity\User;
use App\Form\MedecinType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/medecins')]
#[IsGranted('ROLE_ADMIN')]
class MedecinController extends AbstractController
{
    #[Route('', name: 'app_medecin_admin_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $users = $em->getRepository(User::class)->findAll();

        $medecins = array_filter(
            $users,
            fn (User $user) => in_array('ROLE_MEDECIN', $user->getRoles(), true)
        );

        return $this->render('medecin/admin_index.html.twig', [
            'medecins' => $medecins,
        ]);
    }

    #[Route('/nouveau', name: 'app_medecin_admin_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher
    ): Response {
        $medecin = new User();

        $form = $this->createForm(MedecinType::class, $medecin, [
            'password_required' => true,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $medecin->setEmail(
                mb_strtolower(trim((string) $medecin->getEmail()))
            );
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();

            $medecin->setRoles(['ROLE_MEDECIN']);
            $medecin->setPassword(
                $hasher->hashPassword($medecin, $plainPassword)
            );

            $em->persist($medecin);
            $em->flush();

            $this->addFlash('success', 'Le compte médecin a été créé.');

            return $this->redirectToRoute('app_medecin_admin_index');
        }

        return $this->render('medecin/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_medecin_admin_edit', methods: ['GET', 'POST'])]
    public function edit(
        User $medecin,
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher
    ): Response {
        if (!in_array('ROLE_MEDECIN', $medecin->getRoles(), true)) {
            throw $this->createNotFoundException('Médecin introuvable.');
        }

        $form = $this->createForm(MedecinType::class, $medecin, [
            'password_required' => false,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $medecin->setEmail(
                mb_strtolower(trim((string) $medecin->getEmail()))
            );
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();

            if (!empty($plainPassword)) {
                $medecin->setPassword(
                    $hasher->hashPassword($medecin, $plainPassword)
                );
            }

            // Le compte conserve exclusivement le rôle médecin.
            $medecin->setRoles(['ROLE_MEDECIN']);

            $em->flush();

            $this->addFlash('success', 'Le compte médecin a été modifié.');

            return $this->redirectToRoute('app_medecin_admin_index');
        }

        return $this->render('medecin/edit.html.twig', [
            'medecin' => $medecin,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_medecin_admin_delete', methods: ['POST'])]
    public function delete(
        User $medecin,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (!in_array('ROLE_MEDECIN', $medecin->getRoles(), true)) {
            throw $this->createNotFoundException('Médecin introuvable.');
        }

        if (!$this->isCsrfTokenValid(
            'delete_medecin_' . $medecin->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $creneaux = $em->getRepository(Creneau::class)->findBy([
            'medecinUser' => $medecin,
        ]);

        if (count($creneaux) > 0) {
            $this->addFlash(
                'danger',
                'Suppression impossible : ce médecin possède encore des créneaux. Réaffectez-les avant de supprimer son compte.'
            );

            return $this->redirectToRoute('app_medecin_admin_index');
        }

        $em->remove($medecin);
        $em->flush();

        $this->addFlash('success', 'Le compte médecin a été supprimé.');

        return $this->redirectToRoute('app_medecin_admin_index');
    }
}
