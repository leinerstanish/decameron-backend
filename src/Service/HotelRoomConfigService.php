<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\CreateHotelRoomConfigInput;
use App\Entity\Hotel;
use App\Entity\HotelRoomConfig;
use App\Repository\HotelRoomConfigRepository;
use App\Repository\RoomOptionRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class HotelRoomConfigService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HotelRoomConfigRepository $configRepository,
        private readonly RoomOptionRepository $roomOptionRepository,
    ) {
    }

    public function create(
        CreateHotelRoomConfigInput $input
    ): HotelRoomConfig {
        try {
            return $this->entityManager->wrapInTransaction(
                function (EntityManagerInterface $em) use ($input): HotelRoomConfig {

                    $hotel = $em->find(
                        Hotel::class,
                        $input->hotelId,
                        LockMode::PESSIMISTIC_WRITE
                    );

                    if ($hotel === null) {
                        throw new UnprocessableEntityHttpException(
                            'El hotel seleccionado no existe.'
                        );
                    }

                    $roomOption = $this->roomOptionRepository
                        ->find($input->roomOptionId);

                    if ($roomOption === null) {
                        throw new UnprocessableEntityHttpException(
                            'La combinación seleccionada no es válida.'
                        );
                    }

                    $existing = $this->configRepository->findOneBy([
                        'hotel' => $hotel,
                        'roomOption' => $roomOption,
                    ]);

                    if ($existing !== null) {
                        throw new ConflictHttpException(
                            'Esta combinación ya está registrada para el hotel.'
                        );
                    }

                    $configured = $this->configRepository
                        ->sumQuantityByHotel($input->hotelId);

                    $available = $hotel->getRoomCapacity() - $configured;

                    if ($input->quantity > $available) {
                        throw new UnprocessableEntityHttpException(
                            sprintf(
                                'Capacidad excedida. Solo quedan %d habitaciones disponibles.',
                                $available
                            )
                        );
                    }

                    $config = new HotelRoomConfig();

                    $config
                        ->setHotel($hotel)
                        ->setRoomOption($roomOption)
                        ->setQuantity($input->quantity);

                    $em->persist($config);

                    return $config;
                }
            );
        } catch (UniqueConstraintViolationException $exception) {
            throw new ConflictHttpException(
                'Esta combinación ya está registrada para el hotel.',
                $exception
            );
        }
    }
}
