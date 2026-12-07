<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateHotelRoomConfigInput
{
    #[Assert\Range(min: 1, max: 2147483647)]
    public int $hotelId = 0;

    #[Assert\Range(min: 1, max: 2147483647)]
    public int $roomOptionId = 0;

    #[Assert\Range(min: 1, max: 2147483647)]
    public int $quantity = 0;
}
