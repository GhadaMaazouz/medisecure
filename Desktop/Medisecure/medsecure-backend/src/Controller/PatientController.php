<?php

namespace App\Controller;

use App\Entity\{Creneau, RendezVous, Service, Specialite};
use Doctrine\ORM\{EntityManagerInterface, EntityRepository};
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PatientController extends AbstractController
{
    #[Route('/services', name: 'app_services', methods: ['GET'])]
    public function services(Request $request, EntityManagerInterface $em): Response
    {
        $q = $request->query->getString('q');
        $choix = (int) $request->query->getString('specialite');

        $qb = $em->getRepository(Service::class)->createQueryBuilder('s')
            ->andWhere('s.nom LIKE :q')->setParameter('q', '%'.$q.'%');
        if ($choix) {
            $qb->andWhere('s.specialite = :sp')->setParameter('sp', $choix);
        }

        return $this->render('reservation/services.html.twig', [
            'services' => $qb->getQuery()->getResult(),
            'specialites' => $em->getRepository(Specialite::class)->findAll(),
            'q' => $q,
            'choix' => $choix,
        ]);
    }

    #[Route('/reserver/{id}', name: 'app_reserver', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function reserver(Service $service, Request $request, EntityManagerInterface $em): Response
    {
        $rdv = (new RendezVous())->setService($service)->setPatient($this->getUser());

        $form = $this->createFormBuilder($rdv)
            ->add('creneau', EntityType::class, [
                'class' => Creneau::class,
                'label' => 'Créneau',
                'choice_label' => fn (Creneau $c) => $c->getMedecin().' - '.$c->getDebut()->format('d/m/Y H:i'),
                'query_builder' => fn (EntityRepository $r) => $r->createQueryBuilder('c')
                    ->where('c.debut > :now')
                    ->andWhere('c.id NOT IN (SELECT IDENTITY(r.creneau) FROM App\Entity\RendezVous r WHERE r.statut != :annule)')
                    ->setParameter('now', new \DateTimeImmutable())
                    ->setParameter('annule', 'annulé')
                    ->orderBy('c.debut'),
            ])
            ->add('motif', null, ['required' => false])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($rdv);
            $em->flush();
            $this->addFlash('success', 'Rendez-vous enregistré.');

            return $this->redirectToRoute('app_services');
        }

        return $this->render('reservation/reserver.html.twig', ['form' => $form, 'service' => $service]);
    }
    #[Route('/mes-rendez-vous', name: 'app_mes_rdv', methods: ['GET'])]
#[IsGranted('ROLE_USER')]
public function mesRendezVous(EntityManagerInterface $em): Response
{
    return $this->render('reservation/mes.html.twig', [
        'liste' => $em->getRepository(RendezVous::class)->findBy(['patient' => $this->getUser()]),
    ]);
}

#[Route('/mes-rendez-vous/{id}/annuler', name: 'app_annuler_rdv', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function annuler(RendezVous $rdv, Request $request, EntityManagerInterface $em): Response
{
    if ($rdv->getPatient() !== $this->getUser()
        || !$this->isCsrfTokenValid('annuler'.$rdv->getId(), $request->getPayload()->getString('_token'))) {
        throw $this->createAccessDeniedException();
    }
    $rdv->setStatut('annulé');
    $em->flush();

    return $this->redirectToRoute('app_mes_rdv');
}
}