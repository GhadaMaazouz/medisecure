<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

class CompteController extends AbstractController
{
    #[Route('/mon-compte', name: 'app_compte', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        // Réserver cette fonctionnalité aux patients.
        if (
            $this->isGranted('ROLE_ADMIN')
            || $this->isGranted('ROLE_MEDECIN')
        ) {
            throw $this->createAccessDeniedException(
                'Cette fonctionnalité est réservée aux patients.'
            );
        }

        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createFormBuilder($user)
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'attr' => [
                    'maxlength' => 180,
                    'autocomplete' => 'email',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'L\'adresse e-mail est obligatoire.'
                    ),
                    new Assert\Email(
                        message: 'Adresse e-mail invalide.',
                        mode: 'html5'
                    ),
                    new Assert\Length(max: 180),
                ],
            ])
            ->add('currentPassword', PasswordType::class, [
                'label' => 'Mot de passe actuel (requis pour valider la modification)',
                'mapped' => false,
                'attr' => [
                    'maxlength' => 4096,
                    'autocomplete' => 'current-password',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez saisir votre mot de passe actuel.'
                    ),
                ],
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $currentPassword = (string) $form
                    ->get('currentPassword')
                    ->getData();

                if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
                    $form->get('currentPassword')->addError(
                        new FormError('Mot de passe actuel incorrect.')
                    );

                    $em->refresh($user);

                    return $this->render('compte/index.html.twig', [
                        'form' => $form,
                    ]);
                }

                $user->setEmail(
                    mb_strtolower(trim((string) $user->getEmail()))
                );

                $em->flush();

                $this->addFlash('success', 'Compte mis à jour.');

                return $this->redirectToRoute('app_compte');
            }

            // Annuler les modifications si le formulaire est invalide.
            $em->refresh($user);
        }

        return $this->render('compte/index.html.twig', [
            'form' => $form,
        ]);
    }
}
