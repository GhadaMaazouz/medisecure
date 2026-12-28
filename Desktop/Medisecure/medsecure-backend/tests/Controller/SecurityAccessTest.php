<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecurityAccessTest extends WebTestCase
{
    public function testUnauthenticatedUserCannotAccessAdmin(): void
    {
        $client = static::createClient();

        $client->request('GET', '/admin');

        $this->assertResponseRedirects('/login');
    }

    public function testPatientCannotAccessAdmin(): void
    {
        $client = static::createClient();

        $container = static::getContainer();

        $entityManager = $container->get(EntityManagerInterface::class);

        // Création d'un patient de test
        $patient = new User();

        $patient->setEmail(
            'patient-' . bin2hex(random_bytes(6)) . '@example.test'
        );

        // ROLE_USER est ajouté automatiquement par getRoles()
        $patient->setRoles([]);

        // Le mot de passe est haché avant stockage
        $hasher = $container->get(UserPasswordHasherInterface::class);

        $patient->setPassword(
            $hasher->hashPassword($patient, 'Test-password-123!')
        );

        $entityManager->persist($patient);
        $entityManager->flush();

        try {
            // Connexion simulée avec le firewall main
            $client->loginUser($patient, 'main');

            // Tentative d'accès à l'administration
            $client->request('GET', '/admin');

            // Un patient doit recevoir une réponse 403
            $this->assertResponseStatusCodeSame(403);
        } finally {
            // Nettoyage de la base de test
            $entityManager->remove($patient);
            $entityManager->flush();
        }
    }
    public function testUnauthenticatedUserCannotAccessPatientPages(): void
{
    $client = static::createClient();

    $protectedPaths = [
        '/dashboard',
        '/mon-compte',
        '/mes-rendez-vous',
        '/reserver/1',
    ];

    foreach ($protectedPaths as $path) {
        $client->request('GET', $path);

        $this->assertResponseRedirects('/login');
    }
}
public function testAdminCanAccessAdmin(): void
{
    $client = static::createClient();

    $container = static::getContainer();
    $entityManager = $container->get(EntityManagerInterface::class);

    $admin = new User();

    $admin->setEmail(
        'admin-' . bin2hex(random_bytes(6)) . '@example.test'
    );

    $admin->setRoles(['ROLE_ADMIN']);

    $hasher = $container->get(UserPasswordHasherInterface::class);

    $admin->setPassword(
        $hasher->hashPassword($admin, 'Test-password-123!')
    );

    $entityManager->persist($admin);
    $entityManager->flush();

    try {
        $client->loginUser($admin, 'main');

        $client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
    } finally {
        $entityManager->remove($admin);
        $entityManager->flush();
    }
}

public function testUnauthenticatedUserCannotAccessAdminSections(): void
{
    $client = static::createClient();

    foreach (['/admin/service', '/admin/creneau', '/admin/specialite', '/admin/rendez-vous', '/admin/patient/1'] as $path) {
        $client->request('GET', $path);
        $this->assertResponseRedirects('/login', null, "Expected redirect to /login for $path");
    }
}

public function testPatientCannotAccessAdminSections(): void
{
    $client = static::createClient();
    $container = static::getContainer();
    $entityManager = $container->get(EntityManagerInterface::class);

    $patient = new User();
    $patient->setEmail('patient-sec-' . bin2hex(random_bytes(6)) . '@example.test');
    $patient->setRoles([]);
    $hasher = $container->get(UserPasswordHasherInterface::class);
    $patient->setPassword($hasher->hashPassword($patient, 'Test-password-123!'));

    $entityManager->persist($patient);
    $entityManager->flush();

    try {
        $client->loginUser($patient, 'main');

        foreach (['/admin/service', '/admin/creneau', '/admin/specialite', '/admin/rendez-vous'] as $path) {
            $client->request('GET', $path);
            $this->assertResponseStatusCodeSame(403, "Expected 403 for patient on $path");
        }
    } finally {
        $managedPatient = $entityManager->find(User::class, $patient->getId());
        if ($managedPatient !== null) {
            $entityManager->remove($managedPatient);
            $entityManager->flush();
        }
    }
}

public function testSecurityHeadersArePresentOnPublicPage(): void
{
    $client = static::createClient();
    $client->request('GET', '/');

    $this->assertResponseIsSuccessful();
    $this->assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
    $this->assertResponseHeaderSame('X-Frame-Options', 'DENY');
    $this->assertResponseHeaderSame('Referrer-Policy', 'strict-origin-when-cross-origin');
    $this->assertResponseHasHeader('Content-Security-Policy');
}

public function testGetLogoutIsRejected(): void
{
    $client = static::createClient();
    $client->request('GET', '/logout');

    $this->assertResponseStatusCodeSame(405);
}

public function testAdminServiceDeleteRejectsInvalidCsrfToken(): void
{
    $client = static::createClient();
    $container = static::getContainer();
    $entityManager = $container->get(EntityManagerInterface::class);

    $admin = new User();
    $admin->setEmail('admin-csrf-' . bin2hex(random_bytes(6)) . '@example.test');
    $admin->setRoles(['ROLE_ADMIN']);
    $hasher = $container->get(UserPasswordHasherInterface::class);
    $admin->setPassword($hasher->hashPassword($admin, 'Test-password-123!'));

    $entityManager->persist($admin);
    $entityManager->flush();

    try {
        $client->loginUser($admin, 'main');
        $client->request('POST', '/admin/service/1', ['_token' => 'invalid-csrf-token']);
        $this->assertTrue(
            in_array($client->getResponse()->getStatusCode(), [403, 404], true),
            'Invalid CSRF token must never succeed (expected 403 or 404 if id 1 absent).'
        );
    } finally {
        $entityManager->remove($admin);
        $entityManager->flush();
    }
}
}