<?php

namespace App\Entity;

use App\Repository\HotelRoomConfigRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HotelRoomConfigRepository::class)]
#[ORM\Table(name: 'hotel_room_configs')]
#[ORM\UniqueConstraint(
    name: 'uniq_hotel_room_option',
    columns: ['hotel_id', 'room_option_id']
)]
class HotelRoomConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Hotel $hotel = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?RoomOption $roomOption = null;

    #[ORM\Column]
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
