<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\CreateUserInput;
use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

final class CreateUserController
{
    #[Route('/api/users', name: 'api_users_create', methods: ['POST'], format: 'json')]
    #[IsGranted('ROLE_ADMIN')]
    public function __invoke(
        #[MapRequestPayload(
            acceptFormat: 'json',
            serializationContext: [AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false],
        )]
        CreateUserInput $input,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): JsonResponse {
        $user = (new User())
            ->setFullName($input->fullName)
            ->setEmail($input->email)
            ->setRoles([$input->role]);

        $user->setPassword($passwordHasher->hashPassword($user, $input->password));
        $entityManager->persist($user);

        try {
            $entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return new JsonResponse([
                'message' => 'Ya existe un usuario con ese correo.',
            ], Response::HTTP_CONFLICT);
        }

        return new JsonResponse([
            'id' => $user->getId(),
            'fullName' => $user->getFullName(),
            'email' => $user->getEmail(),
            'roles' => array_values($user->getRoles()),
            'isActive' => $user->isActive(),
        ], Response::HTTP_CREATED);
    }
}
