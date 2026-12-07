<?php

namespace App\Repository;

use App\Entity\Hotel;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Hotel>
 */
class HotelRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Hotel::class);
    }

    public function findCapacitySummary(int $hotelId): ?array
    {
        $result = $this
            ->getEntityManager()
            ->getConnection()
            ->fetchAssociative(
                'SELECT
                h.id,
                h.name,
                h.room_capacity,
                COALESCE(SUM(c.quantity), 0) AS configured
            FROM hotels h
            LEFT JOIN hotel_room_configs c ON c.hotel_id = h.id
            WHERE h.id = :hotelId
            GROUP BY h.id',
                ['hotelId' => $hotelId]
            );

        if ($result === false) {
            return null;
        }

        $capacity = (int) $result['room_capacity'];
        $configured = (int) $result['configured'];

        return [
            'hotelId' => (int) $result['id'],
            'name' => $result['name'],
            'roomCapacity' => $capacity,
            'configuredRooms' => $configured,
            'remainingRooms' => $capacity - $configured,
            'configurationPercentage' => round(
                ($configured / $capacity) * 100,
                2
            ),
        ];
    }
}
