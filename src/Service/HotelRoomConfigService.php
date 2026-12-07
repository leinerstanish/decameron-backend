<?php declare(strict_types=1);

namespace App\Service;

use App\DTO\CreateHotelRoomConfigInput;
use App\DTO\UpdateHotelRoomConfigInput;
use App\Entity\Hotel;
use App\Entity\HotelRoomConfig;
use App\Repository\HotelRoomConfigRepository;
use App\Repository\RoomOptionRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class HotelRoomConfigService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HotelRoomConfigRepository $configRepository,
        private readonly RoomOptionRepository $roomOptionRepository,
    ) {}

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

                    $roomOption = $this
                        ->roomOptionRepository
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

                    $configured = $this
                        ->configRepository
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

    public function update(
        int $id,
        UpdateHotelRoomConfigInput $input
    ): HotelRoomConfig {
        return $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use ($id, $input): HotelRoomConfig {
                $config = $this->lockConfig($em, $id);

                $hotel = $config->getHotel();

                $configured = $this
                    ->configRepository
                    ->sumQuantityByHotel($hotel->getId());

                $newTotal = $configured
                    - $config->getQuantity()
                    + $input->quantity;

                if ($newTotal > $hotel->getRoomCapacity()) {
                    throw new UnprocessableEntityHttpException(
                        'La nueva cantidad supera la capacidad del hotel.'
                    );
                }

                $config->setQuantity($input->quantity);

                return $config;
            }
        );
    }

    public function delete(int $id): void
    {
        $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use ($id): void {
                $config = $this->lockConfig($em, $id);

                $em->remove($config);
            }
        );
    }

    private function lockConfig(
        EntityManagerInterface $em,
        int $id
    ): HotelRoomConfig {
        $hotelId = $em->getConnection()->fetchOne(
            'SELECT hotel_id FROM hotel_room_configs WHERE id = ?',
            [$id]
        );

        if ($hotelId === false) {
            throw new NotFoundHttpException(
                'La configuración no existe.'
            );
        }

        $hotel = $em->find(
            Hotel::class,
            (int) $hotelId,
            LockMode::PESSIMISTIC_WRITE
        );

        if ($hotel === null) {
            throw new NotFoundHttpException(
                'El hotel no existe.'
            );
        }

        $config = $em->find(
            HotelRoomConfig::class,
            $id,
            LockMode::PESSIMISTIC_WRITE
        );

        if ($config === null) {
            throw new NotFoundHttpException(
                'La configuración no existe.'
            );
        }

        return $config;
    }
}
