<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;

final class DashboardService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getSummary(): array
    {
        $connection = $this->entityManager->getConnection();

        // Consultamos los hoteles junto con su capacidad configurada.
        $hotels = $connection->fetchAllAssociative(
            'SELECT
                h.id,
                h.name,
                h.room_capacity,
                c.id AS city_id,
                c.name AS city,
                c.department,
                COALESCE(SUM(hrc.quantity), 0) AS configured
            FROM hotels h
            JOIN cities c ON c.id = h.city_id
            LEFT JOIN hotel_room_configs hrc ON hrc.hotel_id = h.id
            GROUP BY h.id, c.id
            ORDER BY h.name'
        );

        $totalCapacity = 0;
        $configuredRooms = 0;
        $completeHotels = 0;
        $incompleteHotels = [];
        $hotelsByCity = [];

        foreach ($hotels as $hotel) {
            $capacity = (int) $hotel['room_capacity'];
            $configured = (int) $hotel['configured'];
            $remaining = $capacity - $configured;
            $cityId = (int) $hotel['city_id'];

            $totalCapacity += $capacity;
            $configuredRooms += $configured;

            // Agrupamos los hoteles por ciudad.
            if (!isset($hotelsByCity[$cityId])) {
                $hotelsByCity[$cityId] = [
                    'cityId' => $cityId,
                    'city' => $hotel['city'],
                    'department' => $hotel['department'],
                    'total' => 0,
                ];
            }

            $hotelsByCity[$cityId]['total']++;

            if ($remaining === 0) {
                $completeHotels++;
            }

            // Identificamos los hoteles que aún tienen habitaciones por configurar.
            if ($remaining > 0) {
                $incompleteHotels[] = [
                    'id' => (int) $hotel['id'],
                    'name' => $hotel['name'],
                    'city' => $hotel['city'],
                    'roomCapacity' => $capacity,
                    'configuredRooms' => $configured,
                    'remainingRooms' => $remaining,
                    'percentage' => round(
                        ($configured / $capacity) * 100,
                        2
                    ),
                ];
            }
        }

        // Incluimos todos los tipos, incluso los que no tienen habitaciones.
        $distribution = $connection->fetchAllAssociative(
            'SELECT
                rt.id,
                rt.name,
                COALESCE(SUM(hrc.quantity), 0) AS total
            FROM room_types rt
            LEFT JOIN room_options ro ON ro.room_type_id = rt.id
            LEFT JOIN hotel_room_configs hrc ON hrc.room_option_id = ro.id
            GROUP BY rt.id
            ORDER BY rt.id'
        );

        $roomDistribution = array_map(
            static fn (array $room): array => [
                'id' => (int) $room['id'],
                'name' => $room['name'],
                'total' => (int) $room['total'],
            ],
            $distribution
        );

        usort(
            $incompleteHotels,
            static fn (array $a, array $b): int =>
                $b['remainingRooms'] <=> $a['remainingRooms']
        );

        return [
            'totalHotels' => count($hotels),
            'totalCities' => count($hotelsByCity),
            'totalCapacity' => $totalCapacity,
            'configuredRooms' => $configuredRooms,
            'remainingRooms' => $totalCapacity - $configuredRooms,
            'completeHotels' => $completeHotels,
            'incompleteHotelsCount' => count($incompleteHotels),
            'configurationPercentage' => $totalCapacity > 0
                ? round(($configuredRooms / $totalCapacity) * 100, 2)
                : 0,
            'roomDistribution' => $roomDistribution,
            'hotelsByCity' => array_values($hotelsByCity),
            'incompleteHotels' => $incompleteHotels,
        ];
    }
}
