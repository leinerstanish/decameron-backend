<?php

namespace App\Entity;

use App\Repository\RoomOptionRepository;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;


#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/room-options'),
        new Get(uriTemplate: '/room-options/{id}')
    ]
)]

#[ORM\Entity(repositoryClass: RoomOptionRepository::class)]
#[ORM\Table(name: 'room_options')]
#[ORM\UniqueConstraint(
    name: 'uniq_room_type_accommodation',
    columns: ['room_type_id', 'accommodation_id']
)]
class RoomOption
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?RoomType $roomType = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Accommodation $accommodation = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRoomType(): ?Accommodation
    {
        return $this->roomType;
    }

    public function setRoomType(?Accommodation $roomType): static
    {
        $this->roomType = $roomType;

        return $this;
    }

    public function getAccommodation(): ?Accommodation
    {
        return $this->accommodation;
    }

    public function setAccommodation(?Accommodation $accommodation): static
    {
        $this->accommodation = $accommodation;

        return $this;
    }
}
