<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\CreateHotelInput;
use App\Entity\Hotel;
use App\Repository\CityRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class HotelService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CityRepository $cityRepository,
    ) {
    }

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
}
