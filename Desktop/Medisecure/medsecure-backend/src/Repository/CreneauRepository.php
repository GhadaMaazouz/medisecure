<?php

namespace App\Repository;

use App\Entity\Creneau;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Creneau>
 */
class CreneauRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Creneau::class);
    }

    public function hasOverlap(Creneau $creneau): bool
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.medecin = :medecin')
            ->andWhere('c.debut < :fin')
            ->andWhere('c.fin > :debut')
            ->setParameter('medecin', $creneau->getMedecin())
            ->setParameter('debut', $creneau->getDebut())
            ->setParameter('fin', $creneau->getFin());

        // Exclure le créneau actuel lors d'une modification
        if ($creneau->getId() !== null) {
            $qb->andWhere('c.id != :id')
               ->setParameter('id', $creneau->getId());
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
