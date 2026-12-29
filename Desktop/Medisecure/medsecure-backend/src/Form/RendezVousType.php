<?php

namespace App\Form;

use App\Entity\Creneau;
use App\Entity\RendezVous;
use App\Entity\Service;
use App\Entity\User;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RendezVousType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('patient', EntityType::class, [
                'class' => User::class,
                'label' => 'Patient',
                'choice_label' => fn (User $user) => $user->getEmail(),
                'query_builder' => function (EntityRepository $er) {
                    return $er->createQueryBuilder('u')
                        ->andWhere('u.roles LIKE :patientRole')
                        ->andWhere('u.roles NOT LIKE :adminRole')
                        ->andWhere('u.roles NOT LIKE :doctorRole')
                        ->setParameter('patientRole', '%ROLE_USER%')
                        ->setParameter('adminRole', '%ROLE_ADMIN%')
                        ->setParameter('doctorRole', '%ROLE_MEDECIN%')
                        ->orderBy('u.nom', 'ASC');
                },
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'nom',
            ])
            ->add('creneau', EntityType::class, [
                'class' => Creneau::class,
                'label' => 'Créneau',
                'choice_label' => function (Creneau $c) {
                    $medecin = $c->getMedecinUser();

                    $nomMedecin = $medecin
                        ? trim($medecin->getPrenom().' '.$medecin->getNom())
                        : $c->getMedecin();

                    return $nomMedecin.' - '.$c->getDebut()->format('d/m/Y H:i');
                },
            ])
            ->add('statut', ChoiceType::class, [
                'choices' => [
                    'En attente' => 'en attente',
                    'Confirmé' => 'confirmé',
                    'Annulé' => 'annulé',
                ],
            ])
            ->add('motif');
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RendezVous::class,
        ]);
    }
}
