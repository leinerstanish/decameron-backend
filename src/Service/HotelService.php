<?php declare(strict_types=1);

namespace App\Service;

use App\DTO\CreateHotelInput;
use App\Entity\Hotel;
use App\Repository\CityRepository;
use App\Repository\HotelRoomConfigRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class HotelService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CityRepository $cityRepository,
        private readonly HotelRoomConfigRepository $configRepository,
    ) {}

    public function create(CreateHotelInput $input): Hotel
    {
        $city = $this->cityRepository->find($input->cityId);

        if ($city === null) {
            throw new UnprocessableEntityHttpException(
                'La ciudad seleccionada no existe.'
            );
        }

        $hotel = new Hotel();

        $hotel
            ->setName(trim($input->name))
            ->setAddress(trim($input->address))
            ->setTaxId(trim($input->taxId))
            ->setRoomCapacity($input->roomCapacity)
            ->setImageUrl($input->imageUrl ?: null)
            ->setCity($city);

        try {
            $this->entityManager->persist($hotel);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException $exception) {
            throw new ConflictHttpException(
                'Ya existe un hotel con ese nombre en la ciudad seleccionada.',
                $exception
            );
        }

        return $hotel;
    }

    public function update(int $id, CreateHotelInput $input): Hotel
    {
        try {
            return $this->entityManager->wrapInTransaction(
                function (EntityManagerInterface $em) use ($id, $input): Hotel {
                    $hotel = $em->find(
                        Hotel::class,
                        $id,
                        LockMode::PESSIMISTIC_WRITE
                    );

                    if ($hotel === null) {
                        throw new NotFoundHttpException(
                            'El hotel no existe.'
                        );
                    }

                    $city = $this->cityRepository->find($input->cityId);

                    if ($city === null) {
                        throw new UnprocessableEntityHttpException(
                            'La ciudad seleccionada no existe.'
                        );
                    }

                    $configured = $this
                        ->configRepository
                        ->sumQuantityByHotel($id);

                    if ($input->roomCapacity < $configured) {
                        throw new UnprocessableEntityHttpException(
                            sprintf(
                                'La capacidad no puede ser inferior a %d habitaciones configuradas.',
                                $configured
                            )
                        );
                    }

                    $hotel
                        ->setName(trim($input->name))
                        ->setAddress(trim($input->address))
                        ->setTaxId(trim($input->taxId))
                        ->setRoomCapacity($input->roomCapacity)
                        ->setImageUrl($input->imageUrl ?: null)
                        ->setCity($city);
                        

                    return $hotel;
                }
            );
        } catch (UniqueConstraintViolationException $exception) {
            throw new ConflictHttpException(
                'Ya existe un hotel con ese nombre en la ciudad seleccionada.',
                $exception
            );
        }
    }

    public function delete(int $id): void
    {
        $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use ($id): void {
                $hotel = $em->find(
                    Hotel::class,
                    $id,
                    LockMode::PESSIMISTIC_WRITE
                );

                if ($hotel === null) {
                    throw new NotFoundHttpException(
                        'El hotel no existe.'
                    );
                }

                if ($this->configRepository->sumQuantityByHotel($id) > 0) {
                    throw new ConflictHttpException(
                        'Elimina primero las configuraciones de habitaciones.'
                    );
                }

                $em->remove($hotel);
            }
        );
    }
}
