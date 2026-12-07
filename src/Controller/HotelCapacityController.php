<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\HotelRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HotelCapacityController
{
    #[Route(
        '/api/hotels/{id}/capacity',
        name: 'api_hotel_capacity',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function __invoke(
        int $id,
        HotelRepository $repository
    ): JsonResponse {
        $summary = $repository->findCapacitySummary($id);

        if ($summary === null) {
            return new JsonResponse([
                'message' => 'El hotel no existe.',
            ], 404);
        }

        return new JsonResponse($summary);
    }
}
