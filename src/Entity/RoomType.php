<?php

namespace App\Entity;

use App\Repository\RoomTypeRepository;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;


#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/room-types'),
        new Get(uriTemplate: '/room-types/{id}')
    ]
)]
#[ORM\Entity(repositoryClass: RoomTypeRepository::class)]
#[ORM\Table(name: 'room_types')]
#[ORM\UniqueConstraint(
    name: 'uniq_room_type_name',
    columns: ['name']
)]
class RoomType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private ?string $name = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }
}
