<?php

namespace App\Form;

use App\Entity\Service;
use App\Entity\Specialite;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ServiceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom')
            ->add('description')
            ->add('prix', NumberType::class, ['input' => 'string', 'scale' => 2])
            ->add('duree', null, ['label' => 'Durée (minutes)'])
            ->add('specialite', EntityType::class, ['class' => Specialite::class, 'choice_label' => 'nom'])
            ->add('imageFile', FileType::class, [
                'label' => 'Image (JPG, PNG ou WebP, 2 Mo max)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                  new Assert\Image(
    maxSize: '2M',
    mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
    mimeTypesMessage: 'Seules les images JPG, PNG ou WebP sont acceptées.',
    maxSizeMessage: "L'image ne doit pas dépasser 2 Mo.",
    extensions: ['jpg', 'jpeg', 'png', 'webp'],
    extensionsMessage: 'Extension de fichier non autorisée (jpg, jpeg, png ou webp uniquement).',
    maxWidth: 4096,
    maxHeight: 4096,
    maxWidthMessage: "La largeur de l'image ne doit pas dépasser {{ max_width }} pixels.",
    maxHeightMessage: "La hauteur de l'image ne doit pas dépasser {{ max_height }} pixels.",
),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Service::class]);
    }
}