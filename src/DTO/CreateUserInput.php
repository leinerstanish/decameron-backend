<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateUserInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    public readonly string $fullName;

    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public readonly string $email;

    public function __construct(
        string $fullName = '',
        string $email = '',
        #[Assert\NotBlank]
        #[Assert\Length(min: 12)]
        #[Assert\Length(max: 4096, countUnit: Assert\Length::COUNT_BYTES)]
        #[\SensitiveParameter]
        public readonly string $password = '',
        #[Assert\Choice(choices: ['ROLE_USER', 'ROLE_ADMIN'])]
        public readonly string $role = 'ROLE_USER',
    ) {
        $this->fullName = trim($fullName);
        $this->email = mb_strtolower(trim($email));
    }
}
