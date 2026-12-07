<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\HotelRoomConfig;
use App\Service\HotelRoomConfigService;

final class ManageHotelRoomConfigProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly HotelRoomConfigService $service,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): ?HotelRoomConfig {
        $id = (int) $uriVariables['id'];

        if ($operation instanceof Delete) {
            $this->service->delete($id);

            return null;
        }

        return $this->service->update($id, $data);
    }
}
