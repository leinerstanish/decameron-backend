<?php

namespace App\Repository;

use App\Entity\HotelRoomConfig;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HotelRoomConfig>
 */
class HotelRoomConfigRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HotelRoomConfig::class);
    }

    public function sumQuantityByHotel(int $hotelId): int
    {
        return (int) $this
            ->createQueryBuilder('config')
            ->select('COALESCE(SUM(config.quantity), 0)')
            ->where('IDENTITY(config.hotel) = :hotelId')
            ->setParameter('hotelId', $hotelId)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
