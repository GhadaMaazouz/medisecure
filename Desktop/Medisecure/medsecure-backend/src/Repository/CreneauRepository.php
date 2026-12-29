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
            ->andWhere('c.debut < :fin')
            ->andWhere('c.fin > :debut')
            ->setParameter('debut', $creneau->getDebut())
            ->setParameter('fin', $creneau->getFin());

        if ($creneau->getMedecinUser() !== null) {
            // Comparer les créneaux du même compte médecin.
            // Inclure aussi les anciens créneaux non encore liés à un compte.
            $qb->andWhere(
                '(c.medecinUser = :medecinUser OR (c.medecinUser IS NULL AND c.medecin = :medecin))'
            )
            ->setParameter('medecinUser', $creneau->getMedecinUser())
            ->setParameter('medecin', $creneau->getMedecin());
        } else {
            // Compatibilité avec les anciens créneaux non associés.
            $qb->andWhere('c.medecinUser IS NULL')
               ->andWhere('c.medecin = :medecin')
               ->setParameter('medecin', $creneau->getMedecin());
        }

        // Exclure le créneau actuel lors d'une modification.
        if ($creneau->getId() !== null) {
            $qb->andWhere('c.id != :id')
               ->setParameter('id', $creneau->getId());
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
