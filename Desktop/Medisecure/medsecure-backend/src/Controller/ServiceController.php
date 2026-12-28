<?php

namespace App\Controller;

use App\Entity\Service;
use App\Form\ServiceType;
use App\Repository\ServiceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;


#[Route('/admin/service')]
#[IsGranted('ROLE_ADMIN')]
final class ServiceController extends AbstractController
{
    #[Route(name: 'app_service_index', methods: ['GET'])]
    public function index(ServiceRepository $serviceRepository): Response
    {
        return $this->render('service/index.html.twig', [
            'services' => $serviceRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_service_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $service = new Service();
        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$this->uploadImage($form, $service)) {
                return $this->render('service/new.html.twig', [
                    'service' => $service,
                    'form' => $form,
                ]);
            }
            $entityManager->persist($service);
            $entityManager->flush();

            return $this->redirectToRoute('app_service_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('service/new.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_service_show', methods: ['GET'])]
    public function show(Service $service): Response
    {
        return $this->render('service/show.html.twig', [
            'service' => $service,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_service_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Service $service, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$this->uploadImage($form, $service)) {
                return $this->render('service/edit.html.twig', [
                    'service' => $service,
                    'form' => $form,
                ]);
            }
            $entityManager->flush();

            return $this->redirectToRoute('app_service_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('service/edit.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

   

#[Route('/{id}', name: 'app_service_delete', methods: ['POST'])]
public function delete(
    Request $request,
    Service $service,
    EntityManagerInterface $entityManager
): Response {
    if (!$this->isCsrfTokenValid(
        'delete'.$service->getId(),
        $request->getPayload()->getString('_token')
    )) {
        throw $this->createAccessDeniedException('Jeton CSRF invalide.');
    }

    $image = $service->getImage();
    $entityManager->remove($service);
    $entityManager->flush();
    $this->removeImage($image);

    return $this->redirectToRoute(
        'app_service_index',
        [],
        Response::HTTP_SEE_OTHER
    );
}

private function getUploadDirectory(): string
{
    return $this->getParameter('kernel.project_dir') . '/public/uploads/services';
}

private function uploadImage(FormInterface $form, Service $service): bool
{
    /** @var UploadedFile|null $file */
    $file = $form->get('imageFile')->getData();
    if (!$file) {
        return true;
    }

    if (!$file->isValid()) {
        $this->addFlash('error', 'Le fichier envoyé est invalide.');
        return false;
    }

    $allowedExtensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $mimeType = null;
    try {
        $mimeType = $file->getMimeType();
    } catch (\Symfony\Component\Mime\Exception\InvalidArgumentException) {
        if (is_file($file->getPathname()) && class_exists(\finfo::class)) {
            $detected = (new \finfo(\FILEINFO_MIME_TYPE))->file($file->getPathname());
            $mimeType = is_string($detected) ? $detected : null;
        }
    }

    $extension = $allowedExtensions[$mimeType] ?? null;
    if ($extension === null) {
        $this->addFlash('error', 'Format d\'image non autorisé (JPG, PNG ou WebP uniquement).');
        return false;
    }

    $imageInfo = @getimagesize($file->getPathname());
    if ($imageInfo === false || ($imageInfo['mime'] ?? null) !== $mimeType) {
        $this->addFlash('error', 'Le fichier envoyé n\'est pas une image valide.');
        return false;
    }

    $uploadDir = $this->getUploadDirectory();
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        $this->addFlash('error', 'Impossible de préparer le dossier de stockage des images.');
        return false;
    }

    $oldImage = $service->getImage();
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;

    try {
        $file->move($uploadDir, $filename);
    } catch (FileException) {
        $this->addFlash('error', 'Erreur lors de l\'enregistrement de l\'image.');
        return false;
    }

    $service->setImage($filename);
    $this->removeImage($oldImage);

    return true;
}

private function removeImage(?string $filename): void
{
    if (!$filename) {
        return;
    }

    $baseDir = realpath($this->getUploadDirectory());
    if ($baseDir === false) {
        return;
    }

    $safeName = basename($filename);
    $targetPath = realpath($baseDir . DIRECTORY_SEPARATOR . $safeName);
    if ($targetPath === false || !is_file($targetPath)) {
        return;
    }

    if (!str_starts_with($targetPath, $baseDir . DIRECTORY_SEPARATOR)) {
        return;
    }

    @unlink($targetPath);
}

}
