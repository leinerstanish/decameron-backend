<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DashboardService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController
{
    #[Route(
        '/api/dashboard/summary',
        name: 'api_dashboard_summary',
        methods: ['GET']
    )]
    public function __invoke(
        DashboardService $dashboardService
    ): JsonResponse {
        return new JsonResponse(
            $dashboardService->getSummary()
        );
    }
}
