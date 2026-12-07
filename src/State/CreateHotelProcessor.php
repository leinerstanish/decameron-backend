<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\DTO\CreateHotelInput;
use App\Entity\Hotel;
use App\Service\HotelService;

/**
 * @implements ProcessorInterface<CreateHotelInput, Hotel>
 */
final class CreateHotelProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly HotelService $hotelService,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): Hotel {
        return $this->hotelService->create($data);
    }
}
