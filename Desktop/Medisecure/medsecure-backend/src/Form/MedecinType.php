<?php

namespace App\Form;

use App\Entity\User;
use App\Entity\Specialite;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class MedecinType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $passwordRequired = $options['password_required'];

        $builder
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'constraints' => [
                    new Assert\NotBlank(message: 'Le prénom est obligatoire.'),
                    new Assert\Length(max: 100),
                ],
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'constraints' => [
                    new Assert\NotBlank(message: 'Le nom est obligatoire.'),
                    new Assert\Length(max: 100),
                ],
            ])
            ->add('dateNaissance', DateType::class, [
                'label' => 'Date de naissance',
                'widget' => 'single_text',
                'required' => false,
                'input' => 'datetime_immutable',
                'html5' => true,
            ])
            ->add('specialite', EntityType::class, [
                'class' => Specialite::class,
                'choice_label' => 'nom',
                'placeholder' => 'Choisir une spécialité',
                'label' => 'Spécialité',
                'required' => false,
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'constraints' => [
                    new Assert\NotBlank(message: 'L’adresse email est obligatoire.'),
                    new Assert\Email(message: 'Adresse email invalide.'),
                    new Assert\Length(max: 180),
                ],
            ])
            ->add('plainPassword', PasswordType::class, [
                'mapped' => false,
                'label' => $passwordRequired
                    ? 'Mot de passe'
                    : 'Nouveau mot de passe (facultatif)',
                'required' => $passwordRequired,
                'attr' => ['autocomplete' => 'new-password'],
                'constraints' => $passwordRequired
                    ? [
                        new Assert\NotBlank(message: 'Le mot de passe est obligatoire.'),
                        new Assert\Length(
                            min: 12,
                            minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
                            max: 4096
                        ),
                    ]
                    : [
                        new Assert\Length(
                            min: 12,
                            minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
                            max: 4096
                        ),
                    ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'password_required' => false,
        ]);

        $resolver->setAllowedTypes('password_required', 'bool');
    }
}
