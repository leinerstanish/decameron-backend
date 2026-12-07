<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\DTO\CreateHotelRoomConfigInput;
use App\DTO\UpdateHotelRoomConfigInput;
use App\Repository\HotelRoomConfigRepository;
use App\State\CreateHotelRoomConfigProcessor;
use App\State\ManageHotelRoomConfigProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: HotelRoomConfigRepository::class)]
#[ORM\Table(name: 'hotel_room_configs')]
#[ORM\UniqueConstraint(
    name: 'uniq_hotel_room_option',
    columns: ['hotel_id', 'room_option_id']
)]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/hotel-room-configs/{id}'
        ),
        new GetCollection(
            uriTemplate: '/hotel-room-configs'
        ),
        new GetCollection(
            uriTemplate: '/hotels/{hotelId}/room-configs',
            uriVariables: [
                'hotelId' => new Link(
                    fromClass: Hotel::class,
                    toProperty: 'hotel'
                )
            ],
            paginationEnabled: false
        ),
        new Post(
            uriTemplate: '/hotel-room-configs',
            input: CreateHotelRoomConfigInput::class,
            processor: CreateHotelRoomConfigProcessor::class
        ),
        new Put(
            uriTemplate: '/hotel-room-configs/{id}',
            input: UpdateHotelRoomConfigInput::class,
            read: false,
            processor: ManageHotelRoomConfigProcessor::class
        ),
        new Delete(
            uriTemplate: '/hotel-room-configs/{id}',
            processor: ManageHotelRoomConfigProcessor::class
        )
    ],
    normalizationContext: [
        'groups' => ['hotel-room-config:read']
    ]
)]
class HotelRoomConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['hotel-room-config:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['hotel-room-config:read'])]
    private ?Hotel $hotel = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['hotel-room-config:read'])]
    private ?RoomOption $roomOption = null;

    #[ORM\Column]
    #[Groups(['hotel-room-config:read'])]
    private ?int $quantity = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHotel(): ?Hotel
    {
        return $this->hotel;
    }

    public function setHotel(?Hotel $hotel): static
    {
        $this->hotel = $hotel;

        return $this;
    }

    public function getRoomOption(): ?RoomOption
    {
        return $this->roomOption;
    }

    public function setRoomOption(?RoomOption $roomOption): static
    {
        $this->roomOption = $roomOption;

        return $this;
    }

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }
}
