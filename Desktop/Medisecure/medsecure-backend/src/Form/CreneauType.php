<?php

namespace App\Form;

use App\Entity\Creneau;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CreneauType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('medecinUser', EntityType::class, [
                'class' => User::class,
                'choice_label' => function (User $user): string {
                    return sprintf(
                        '%s %s (%s)',
                        $user->getPrenom(),
                        $user->getNom(),
                        $user->getEmail()
                    );
                },
                'query_builder' => function (UserRepository $repository) {
                    return $repository->createQueryBuilder('u')
                        ->andWhere('u.roles LIKE :role')
                        ->setParameter('role', '%ROLE_MEDECIN%')
                        ->orderBy('u.nom', 'ASC');
                },
                'label' => 'Médecin',
                'placeholder' => 'Sélectionner un médecin',
                'required' => true,
            ])
            ->add('debut', DateTimeType::class, [
                'widget' => 'single_text',
            ])
            ->add('fin', DateTimeType::class, [
                'widget' => 'single_text',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Creneau::class,
        ]);
    }
}
