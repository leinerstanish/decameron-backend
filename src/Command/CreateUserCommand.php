<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:user:create',
    description: 'Registra un usuario en el sistema.'
)]
final class CreateUserCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        $name = trim((string) $io->ask('Nombre completo'));
        $email = mb_strtolower(
            trim((string) $io->ask('Correo electrónico'))
        );

        if ($name === '' || mb_strlen($name) > 150) {
            $io->error('El nombre no es válido.');

            return Command::FAILURE;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 180
        ) {
            $io->error('El correo electrónico no es válido.');

            return Command::FAILURE;
        }

        if ($this->userRepository->findOneBy(['email' => $email])) {
            $io->error('Ya existe un usuario con ese correo.');

            return Command::FAILURE;
        }

        $password = (string) $io->askHidden('Contraseña');
        $confirmation = (string) $io->askHidden('Confirma la contraseña');

        if (strlen($password) < 12 || $password !== $confirmation) {
            $io->error(
                'La contraseña debe tener al menos 12 caracteres y coincidir con la confirmación.'
            );

            return Command::FAILURE;
        }

        $role = $io->choice(
            'Perfil de acceso',
            ['ROLE_ADMIN', 'ROLE_USER'],
            'ROLE_USER'
        );

        $user = new User();

        $user
            ->setFullName($name)
            ->setEmail($email)
            ->setRoles([$role])
            ->setIsActive(true);

        // Guardamos el hash, nunca la contraseña original.
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, $password)
        );

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success('Usuario registrado correctamente.');

        return Command::SUCCESS;
    }
}
