<?php

namespace App\Entity;

use App\Repository\CityRepository;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;


#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/cities'),
        new Get(uriTemplate: '/cities/{id}')
    ]
)]


#[ORM\Entity(repositoryClass: CityRepository::class)]
#[ORM\Table(name: 'cities')]
#[ORM\UniqueConstraint(
    name: 'uniq_city_department',
    columns: ['name', 'department']
)]
class City
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private ?string $name = null;

    #[ORM\Column(length: 120)]
    private ?string $department = null;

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

   public function getDepartment(): ?string
    {
        return $this->department;
    }

    public function setDepartment(string $department): static
    {   
        $this->department = $department;

        return $this;
    }
}
