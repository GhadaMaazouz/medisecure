<?php

use App\Entity\Service;
use App\Entity\Specialite;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// Charger les variables du fichier .env
(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

// Démarrer Symfony
$kernel = new App\Kernel('dev', true);
$kernel->boot();

/** @var EntityManagerInterface $em */
$em = $kernel->getContainer()->get('doctrine')->getManager();

$data = [
    [
        'nom' => 'Neurologie',
        'description' => 'Diagnostic et suivi des maladies du système nerveux.',
        'service' => 'Consultation neurologique',
        'prix' => '80.00',
        'duree' => 30,
    ],
    [
        'nom' => 'Ophtalmologie',
        'description' => 'Prévention et suivi de la santé des yeux.',
        'service' => 'Consultation ophtalmologique',
        'prix' => '60.00',
        'duree' => 30,
    ],
    [
        'nom' => 'Cardiologie',
        'description' => 'Diagnostic et suivi des maladies cardiovasculaires.',
        'service' => 'Consultation cardiologique',
        'prix' => '90.00',
        'duree' => 40,
    ],
    [
        'nom' => 'Médecine générale',
        'description' => 'Consultations et suivi médical général.',
        'service' => 'Consultation générale',
        'prix' => '40.00',
        'duree' => 20,
    ],
    [
        'nom' => 'Orthopédie',
        'description' => 'Prise en charge des troubles des os et des articulations.',
        'service' => 'Consultation orthopédique',
        'prix' => '70.00',
        'duree' => 30,
    ],
    [
        'nom' => 'ORL',
        'description' => 'Soins des oreilles, du nez et de la gorge.',
        'service' => 'Consultation ORL',
        'prix' => '60.00',
        'duree' => 30,
    ],
];

foreach ($data as $item) {
    $specialite = $em->getRepository(Specialite::class)
        ->findOneBy(['nom' => $item['nom']]);

    if (!$specialite) {
        $specialite = (new Specialite())
            ->setNom($item['nom'])
            ->setDescription($item['description']);

        $em->persist($specialite);
        $em->flush();

        echo "Spécialité créée : {$item['nom']}\n";
    }

    $service = $em->getRepository(Service::class)
        ->findOneBy([
            'nom' => $item['service'],
            'specialite' => $specialite,
        ]);

    if (!$service) {
        $service = (new Service())
            ->setNom($item['service'])
            ->setDescription($item['description'])
            ->setPrix($item['prix'])
            ->setDuree($item['duree'])
            ->setSpecialite($specialite);

        $em->persist($service);

        echo "Service créé : {$item['service']}\n";
    } else {
        echo "Service déjà existant : {$item['service']}\n";
    }
}

$em->flush();

echo "\nInsertion terminée.\n";

$kernel->shutdown();
