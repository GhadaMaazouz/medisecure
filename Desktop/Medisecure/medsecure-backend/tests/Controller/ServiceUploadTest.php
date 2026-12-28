<?php

namespace App\Tests\Controller;

use App\Controller\ServiceController;
use App\Entity\Service;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Validation;

class ServiceUploadTest extends TestCase
{
    private string $tempProjectDir;
    private string $uploadDir;
    private ServiceController $controller;
    private Session $session;

    protected function setUp(): void
    {
        $this->tempProjectDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'var' . DIRECTORY_SEPARATOR . 'medisecure_upload_' . bin2hex(random_bytes(6));
        $this->uploadDir = $this->tempProjectDir . '/public/uploads/services';
        mkdir($this->uploadDir, 0755, true);

        $this->session = new Session(new MockArraySessionStorage());
        $request = Request::create('/admin/service/new', 'POST');
        $request->setSession($this->session);

        $requestStack = new RequestStack();
        $requestStack->push($request);

        $container = new Container();
        $container->set('parameter_bag', new ParameterBag([
            'kernel.project_dir' => $this->tempProjectDir,
        ]));
        $container->set('request_stack', $requestStack);

        $this->controller = new ServiceController();
        $this->controller->setContainer($container);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempProjectDir);
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private function buildImageForm(?UploadedFile $file)
    {
        $form = Forms::createFormFactoryBuilder()
            ->addExtension(new HttpFoundationExtension())
            ->getFormFactory()
            ->createBuilder(FormType::class)
            ->add('imageFile', FileType::class, ['mapped' => false, 'required' => false])
            ->getForm();

        $form->submit(['imageFile' => $file]);

        return $form;
    }

    private function invokeUploadImage($form, Service $service): bool
    {
        $method = new \ReflectionMethod(ServiceController::class, 'uploadImage');
        $method->setAccessible(true);

        return $method->invoke($this->controller, $form, $service);
    }

    private function invokeRemoveImage(?string $filename): void
    {
        $method = new \ReflectionMethod(ServiceController::class, 'removeImage');
        $method->setAccessible(true);

        $method->invoke($this->controller, $filename);
    }

    private function createTempPngFile(): string
    {
        $path = $this->tempProjectDir . '/sample_' . bin2hex(random_bytes(4)) . '.png';
        $img = imagecreatetruecolor(10, 10);
        imagepng($img, $path);
        imagedestroy($img);

        return $path;
    }

    private function createTempJpegFile(): string
    {
        $path = $this->tempProjectDir . '/sample_' . bin2hex(random_bytes(4)) . '.jpg';
        $img = imagecreatetruecolor(10, 10);
        imagejpeg($img, $path, 90);
        imagedestroy($img);

        return $path;
    }

    public function testNoFileReturnsTrueAndPreservesExistingImage(): void
    {
        $service = (new Service())->setImage('existing.jpg');
        $form = $this->buildImageForm(null);

        $result = $this->invokeUploadImage($form, $service);

        $this->assertTrue($result, implode(' | ', $this->session->getFlashBag()->get('error')));
        $this->assertSame('existing.jpg', $service->getImage());
    }

    public function testValidPngIsSavedWithRandomHexName(): void
    {
        $pngPath = $this->createTempPngFile();
        $uploaded = new UploadedFile($pngPath, 'mon image../../evil.png', 'image/png', null, true);

        $service = new Service();
        $form = $this->buildImageForm($uploaded);

        $result = $this->invokeUploadImage($form, $service);

        $this->assertTrue($result, implode(' | ', $this->session->getFlashBag()->get('error')));
        $savedName = (string) $service->getImage();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', $savedName);
        $this->assertFileExists($this->uploadDir . '/' . $savedName);
    }

    public function testValidJpegReplacesAndDeletesOldImage(): void
    {
        $oldName = '0123456789abcdef0123456789abcdef.jpg';
        $oldPath = $this->uploadDir . '/' . $oldName;
        file_put_contents($oldPath, 'old-content');

        $jpegPath = $this->createTempJpegFile();
        $uploaded = new UploadedFile($jpegPath, 'cardio.jpg', 'image/jpeg', null, true);

        $service = (new Service())->setImage($oldName);
        $form = $this->buildImageForm($uploaded);

        $result = $this->invokeUploadImage($form, $service);

        $this->assertTrue($result, implode(' | ', $this->session->getFlashBag()->get('error')));
        $this->assertFileDoesNotExist($oldPath);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.jpg$/', (string) $service->getImage());
        $this->assertFileExists($this->uploadDir . '/' . $service->getImage());
    }

    public function testFakePhpFileDisguisedAsJpgIsRejectedAndOldImageKept(): void
    {
        $oldName = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.jpg';
        $oldPath = $this->uploadDir . '/' . $oldName;
        file_put_contents($oldPath, 'keep-me');

        $fakePath = $this->tempProjectDir . '/shell.jpg';
        file_put_contents($fakePath, '<?php echo "EXEC";');
        $uploaded = new UploadedFile($fakePath, 'shell.jpg', 'image/jpeg', null, true);

        $service = (new Service())->setImage($oldName);
        $form = $this->buildImageForm($uploaded);

        $result = $this->invokeUploadImage($form, $service);

        $this->assertFalse($result);
        $this->assertSame($oldName, $service->getImage());
        $this->assertFileExists($oldPath);
        $this->assertNotEmpty($this->session->getFlashBag()->get('error'));
    }

    public function testRemoveImageBlocksPathTraversal(): void
    {
        $outsideFile = $this->tempProjectDir . '/secret.txt';
        file_put_contents($outsideFile, 'do-not-delete');

        $this->invokeRemoveImage('../../secret.txt');

        $this->assertFileExists($outsideFile);
    }

    public function testServiceImageConstraintRejectsOversizedFile(): void
    {
        $bigPath = $this->tempProjectDir . '/big.jpg';
        file_put_contents($bigPath, str_repeat('0', 2 * 1024 * 1024 + 1024));
        $uploaded = new UploadedFile($bigPath, 'big.jpg', 'image/jpeg', null, true);

        $validator = Validation::createValidator();
        $constraint = new Image(
            maxSize: '2M',
            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
            extensions: ['jpg', 'jpeg', 'png', 'webp'],
            maxWidth: 4096,
            maxHeight: 4096,
        );

        $violations = $validator->validate($uploaded, $constraint);

        $this->assertGreaterThan(0, count($violations));
    }

    public function testServiceImageConstraintRejectsOversizedDimensions(): void
    {
        $hugePath = $this->tempProjectDir . '/huge.png';
        $img = imagecreatetruecolor(4100, 10);
        imagepng($img, $hugePath);
        imagedestroy($img);

        $uploaded = new UploadedFile($hugePath, 'huge.png', 'image/png', null, true);

        $validator = Validation::createValidator();
        $constraint = new Image(
            maxSize: '2M',
            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
            extensions: ['jpg', 'jpeg', 'png', 'webp'],
            maxWidth: 4096,
            maxHeight: 4096,
        );

        $violations = $validator->validate($uploaded, $constraint);

        $this->assertGreaterThan(0, count($violations));
    }
}
