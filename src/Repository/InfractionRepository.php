<?php

namespace App\Repository;

use App\Entity\Infraction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Infraction>
 */
class InfractionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Infraction::class);
    }

    public function findByFilters(?int $teamId, ?int $driverId, ?\DateTime $date): array
    {
        $queryBuilder = $this->createQueryBuilder('i')
            ->leftJoin('i.driver', 'd')
            ->leftJoin('d.team', 'dt')
            ->leftJoin('i.team', 't')
            ->orderBy('i.occurredAt', 'DESC');

        if ($teamId !== null) {
            $queryBuilder->andWhere('t.id = :team OR dt.id = :team')
                ->setParameter('team', $teamId);
        }
        if ($driverId !== null) {
            $queryBuilder->andWhere('d.id = :driver')
                ->setParameter('driver', $driverId);
        }
        if ($date !== null) {
            $queryBuilder->andWhere('i.occurredAt = :date')
                ->setParameter('date', $date, Types::DATE_MUTABLE);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}