<?php

namespace App\Repository;

use App\Entity\Order;
use App\Entity\Users;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    /**
     * @return Order[]
     */
    public function findHistoryByUser(Users $user): array
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.subOrders', 's')
            ->addSelect('s')

            ->leftJoin('s.Id_Products', 'p')
            ->addSelect('p')

            ->leftJoin('o.time_slot', 't')
            ->addSelect('t')

            ->leftJoin('t.pickupPoint', 'pp')
            ->addSelect('pp')

            ->where('o.Id_User = :user')
            ->setParameter('user', $user)

            ->orderBy('o.id', 'DESC')

            ->getQuery()
            ->getResult();
    }
//    /**
//     * @return Order[] Returns an array of Order objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('o.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Order
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
