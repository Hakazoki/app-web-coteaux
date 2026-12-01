<?php

namespace App\Repository;

use App\Entity\PickupPoint;
use App\Entity\TimeSlot;
use App\Enum\StatusOrder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TimeSlot>
 */
class TimeSlotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TimeSlot::class);
    }

    /**
     * Propose seulement des créneaux disponibles.
     *
     * @return list<TimeSlot>
     */
    public function findAvailable(?PickupPoint $pickupPoint = null, ?\DateTimeImmutable $now = null): array
    {
        $qb = $this->createQueryBuilder('s')
            ->leftJoin('s.orders', 'o', 'WITH', 'o.status <> :canceled')
            ->where('s.startAt > :now')
            ->groupBy('s.id')
            ->having('COUNT(o.id) < s.capacity')
            ->orderBy('s.startAt', 'ASC')
            ->setParameter('canceled', StatusOrder::CANCELED)
            ->setParameter('now', $now ?? new \DateTimeImmutable());

        if (null !== $pickupPoint) {
            $qb->andWhere('s.pickupPoint = :point')->setParameter('point', $pickupPoint);
        }

        return $qb->getQuery()->getResult();
    }
}
