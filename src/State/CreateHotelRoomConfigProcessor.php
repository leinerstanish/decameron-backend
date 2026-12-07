<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\DTO\CreateHotelRoomConfigInput;
use App\Entity\HotelRoomConfig;
use App\Service\HotelRoomConfigService;

/**
 * @implements ProcessorInterface<
 *     CreateHotelRoomConfigInput,
 *     HotelRoomConfig
 * >
 */
final class CreateHotelRoomConfigProcessor implements ProcessorInterface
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
    ): HotelRoomConfig {
        return $this->service->create($data);
    }
}
