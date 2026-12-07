<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Hotel;
use App\Service\HotelService;

final class ManageHotelProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly HotelService $service,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): ?Hotel {
        $id = (int) $uriVariables['id'];

        if ($operation instanceof Delete) {
            $this->service->delete($id);

            return null;
        }

        return $this->service->update($id, $data);
    }
}
