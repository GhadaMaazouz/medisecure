<?php

namespace App\Form;

use App\Entity\Creneau;
use App\Entity\RendezVous;
use App\Entity\Service;
use App\Entity\User;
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
            ->add('patient', EntityType::class, ['class' => User::class, 'choice_label' => 'email'])
            ->add('service', EntityType::class, ['class' => Service::class, 'choice_label' => 'nom'])
            ->add('creneau', EntityType::class, [
                'class' => Creneau::class,
                'label' => 'Créneau',
                'choice_label' => fn (Creneau $c) => $c->getMedecin().' - '.$c->getDebut()->format('d/m/Y H:i'),
            ])
            ->add('statut', ChoiceType::class, [
                'choices' => ['En attente' => 'en attente', 'Confirmé' => 'confirmé', 'Annulé' => 'annulé'],
            ])
            ->add('motif');
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => RendezVous::class]);
    }
}