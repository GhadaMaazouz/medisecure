<?php

namespace App\Repository;

use App\Entity\Creneau;
use App\Entity\RendezVous;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class RendezVousRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RendezVous::class);
    }

    public function rechercher(
        ?string $email = null,
        ?string $statut = null,
        ?int $serviceId = null,
        ?string $date = null
    ): array {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.patient', 'p')
            ->leftJoin('r.service', 's')
            ->leftJoin('r.creneau', 'c')
            ->addSelect('p', 's', 'c')
            ->orderBy('c.debut', 'DESC');

        if ($email !== null && trim($email) !== '') {
            $emailSearch = mb_substr(mb_strtolower(trim($email)), 0, 100);
            $emailSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $emailSearch);
            $qb->andWhere('LOWER(p.email) LIKE :email')
                ->setParameter('email', '%' . $emailSearch . '%');
        }

        if ($statut !== null && in_array($statut, ['en attente', 'confirmé', 'annulé'], true)) {
            $qb->andWhere('r.statut = :statut')
                ->setParameter('statut', $statut);
        }

        if ($serviceId !== null && $serviceId > 0) {
            $qb->andWhere('s.id = :serviceId')
                ->setParameter('serviceId', $serviceId);
        }

        if ($date !== null && $date !== '') {
            $dateDebut = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if ($dateDebut !== false && $dateDebut->format('Y-m-d') === $date) {
                $dateFin = $dateDebut->modify('+1 day');

                $qb->andWhere('c.debut >= :dateDebut')
                    ->andWhere('c.debut < :dateFin')
                    ->setParameter('dateDebut', $dateDebut)
                    ->setParameter('dateFin', $dateFin);
            }
        }

        return $qb->getQuery()->getResult();
    }

    public function isCreneauTaken(Creneau $creneau, ?int $excludeRendezVousId = null): bool
    {
        $qb = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.creneau = :creneau')
            ->andWhere('r.statut != :annule')
            ->setParameter('creneau', $creneau)
            ->setParameter('annule', 'annulé');

        if ($excludeRendezVousId !== null) {
            $qb->andWhere('r.id != :id')
                ->setParameter('id', $excludeRendezVousId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
