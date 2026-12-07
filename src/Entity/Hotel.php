<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\DTO\CreateHotelInput;
use App\Repository\HotelRepository;
use App\State\CreateHotelProcessor;
use App\State\ManageHotelProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: HotelRepository::class)]
#[ORM\Table(name: 'hotels')]
#[ORM\UniqueConstraint(
    name: 'uniq_hotel_city_name',
    columns: ['city_id', 'normalized_name']
)]
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/hotels'),
        new Get(uriTemplate: '/hotels/{id}'),
        new Post(
            uriTemplate: '/hotels',
            input: CreateHotelInput::class,
            processor: CreateHotelProcessor::class
        ),
        new Put(
            uriTemplate: '/hotels/{id}',
            input: CreateHotelInput::class,
            read: false,
            processor: ManageHotelProcessor::class
        ),
        new Delete(
            uriTemplate: '/hotels/{id}',
            processor: ManageHotelProcessor::class
        )
    ],
    normalizationContext: ['groups' => ['hotel:read']]
)]
class Hotel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['hotel:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Groups(['hotel:read'])]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Groups(['hotel:read'])]
    private ?string $address = null;

    #[ORM\Column(length: 30)]
    #[Groups(['hotel:read'])]
    private ?string $taxId = null;

    #[ORM\Column]
    #[Groups(['hotel:read'])]
    private ?int $roomCapacity = null;

    #[ORM\Column(length: 150)]
    #[Groups(['hotel:read'])]
    private ?string $normalizedName = null;

    #[ORM\Column(length: 2048, nullable: true)]
    #[Groups(['hotel:read'])]
    private ?string $imageUrl = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?City $city = null;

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
        $this->name = trim($name);

        $this->normalizedName = mb_strtolower(
            trim(preg_replace('/\s+/u', ' ', $this->name) ?? $this->name),
            'UTF-8'
        );

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getTaxId(): ?string
    {
        return $this->taxId;
    }

    public function setTaxId(string $taxId): static
    {
        $this->taxId = $taxId;

        return $this;
    }

    public function getRoomCapacity(): ?int
    {
        return $this->roomCapacity;
    }

    public function setRoomCapacity(int $roomCapacity): static
    {
        $this->roomCapacity = $roomCapacity;

        return $this;
    }

    public function getNormalizedName(): ?string
    {
        return $this->normalizedName;
    }

    public function setNormalizedName(string $normalizedName): static
    {
        $this->normalizedName = $normalizedName;

        return $this;
    }

    public function getCity(): ?City
    {
        return $this->city;
    }

    public function setCity(?City $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function setImageUrl(?string $imageUrl): static
    {
        $this->imageUrl = $imageUrl;

        return $this;
    }
}
