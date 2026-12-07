<?php declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateHotelInput
{
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 150)]
    public string $name = '';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    public string $address = '';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 30)]
    public string $taxId = '';

    #[Assert\Range(min: 1, max: 2147483647)]
    public int $roomCapacity = 0;

    #[Assert\Range(min: 1, max: 2147483647)]
    public int $cityId = 0;

    #[Assert\Length(max: 2048)]
    #[Assert\Url(
        protocols: ['https'],
        requireTld: true
    )]
    public ?string $imageUrl = null;
}
