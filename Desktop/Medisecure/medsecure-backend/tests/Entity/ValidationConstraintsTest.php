<?php

namespace App\Tests\Entity;

use App\Entity\Creneau;
use App\Entity\RendezVous;
use App\Entity\Service;
use App\Entity\Specialite;
use App\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ValidationConstraintsTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    public function testCreneauRejectsInvalidTimeRangeAndTooLongDoctorName(): void
    {
        $creneau = (new Creneau())
            ->setMedecin(str_repeat('A', 101))
            ->setDebut(new \DateTimeImmutable('2027-01-10 11:00'))
            ->setFin(new \DateTimeImmutable('2027-01-10 10:00'));

        $violations = $this->validator->validate($creneau);

        $this->assertGreaterThanOrEqual(2, count($violations));
    }

    public function testCreneauAcceptsValidData(): void
    {
        $creneau = (new Creneau())
            ->setMedecin('Dr House')
            ->setDebut(new \DateTimeImmutable('2027-01-10 10:00'))
            ->setFin(new \DateTimeImmutable('2027-01-10 10:30'));

        $this->assertCount(0, $this->validator->validate($creneau));
    }

    public function testRendezVousRejectsInvalidStatutAndLongMotif(): void
    {
        $rdv = (new RendezVous())
            ->setPatient(new User())
            ->setService(new Service())
            ->setCreneau(new Creneau())
            ->setStatut('invalide')
            ->setMotif(str_repeat('x', 256));

        $violations = $this->validator->validate($rdv);

        $this->assertGreaterThanOrEqual(2, count($violations));
    }

    public function testServiceRejectsNegativePriceZeroDurationAndLongDescription(): void
    {
        $service = (new Service())
            ->setNom('Test')
            ->setDescription(str_repeat('d', 5001))
            ->setPrix('-5.00')
            ->setDuree(0)
            ->setSpecialite(new Specialite());

        $violations = $this->validator->validate($service);

        $this->assertGreaterThanOrEqual(3, count($violations));
    }

    public function testUserRejectsInvalidEmail(): void
    {
        $user = (new User())->setEmail('pas-un-email');

        $this->assertGreaterThan(0, count($this->validator->validateProperty($user, 'email')));
    }

    public function testImageConstraintRejectsFakePhpUpload(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'medisecure_test_');
        $phpPath = $tmpFile . '.jpg';
        file_put_contents($phpPath, '<?php echo "EXEC";');

        try {
            $uploaded = new UploadedFile($phpPath, 'shell.jpg', 'image/jpeg', null, true);
            $constraint = new Image(
                maxSize: '2M',
                mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                extensions: ['jpg', 'jpeg', 'png', 'webp'],
                maxWidth: 4096,
                maxHeight: 4096,
            );

            $violations = $this->validator->validate($uploaded, $constraint);

            $this->assertGreaterThan(0, count($violations));
        } finally {
            @unlink($tmpFile);
            @unlink($phpPath);
        }
    }

    public function testImageConstraintRejectsPhpExtensionEvenWithValidPngBytes(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'medisecure_png_');
        // Minimal 1x1 valid PNG
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        file_put_contents($tmpFile, $png);

        try {
            $uploaded = new UploadedFile($tmpFile, 'evil.php', 'image/png', null, true);
            $constraint = new Image(
                maxSize: '2M',
                mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                extensions: ['jpg', 'jpeg', 'png', 'webp'],
                maxWidth: 4096,
                maxHeight: 4096,
            );

            $violations = $this->validator->validate($uploaded, $constraint);

            $this->assertGreaterThan(0, count($violations));
        } finally {
            @unlink($tmpFile);
        }
    }
}
