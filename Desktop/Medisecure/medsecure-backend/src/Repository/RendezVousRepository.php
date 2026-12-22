<?php

namespace App\Repository;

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
            $qb->andWhere('LOWER(p.email) LIKE :email')
                ->setParameter('email', '%' . mb_strtolower(trim($email)) . '%');
        }

        if ($statut !== null && $statut !== '') {
            $qb->andWhere('r.statut = :statut')
                ->setParameter('statut', $statut);
        }

        if ($serviceId !== null) {
            $qb->andWhere('s.id = :serviceId')
                ->setParameter('serviceId', $serviceId);
        }

        if ($date !== null && $date !== '') {
            $dateDebut = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if ($dateDebut !== false) {
                $dateFin = $dateDebut->modify('+1 day');

                $qb->andWhere('c.debut >= :dateDebut')
                    ->andWhere('c.debut < :dateFin')
                    ->setParameter('dateDebut', $dateDebut)
                    ->setParameter('dateFin', $dateFin);
            }
        }

        return $qb->getQuery()->getResult();
    }
}
