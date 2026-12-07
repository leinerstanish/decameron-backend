<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AccessToken;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/auth')]
final class AuthController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security,
    ) {
    }

    #[Route('/login', name: 'api_auth_login', methods: ['POST'])]
    public function login(): JsonResponse
    {
        $user = $this->security->getUser();

        if (!$user instanceof User || !$user->isActive()) {
            return new JsonResponse([
                'message' => 'Credenciales incorrectas.',
            ], 401);
        }

        // Generamos un token distinto para cada inicio de sesión.
        $token = bin2hex(random_bytes(32));

        $session = new AccessToken(
            $user,
            hash('sha256', $token)
        );

        $this->entityManager->persist($session);
        $this->entityManager->flush();

        return new JsonResponse([
            'token' => $token,
            'tokenType' => 'Bearer',
            'expiresAt' => $session->getExpiresAt()->format(DATE_ATOM),
            'user' => $this->userData($user),
        ], 200, ['Cache-Control' => 'no-store']);
    }

    #[Route('/me', name: 'api_auth_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            return new JsonResponse([
                'message' => 'No has iniciado sesión.',
            ], 401);
        }

        return new JsonResponse(
            $this->userData($user),
            200,
            ['Cache-Control' => 'no-store']
        );
    }

    #[Route('/logout', name: 'api_auth_logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        $authorization = $request->headers->get(
            'Authorization',
            ''
        );

        if (!preg_match('/^Bearer\s+(\S+)$/i', $authorization, $matches)) {
            return new JsonResponse([
                'message' => 'Token no válido.',
            ], 401);
        }

        $session = $this->entityManager
            ->getRepository(AccessToken::class)
            ->findOneBy([
                'tokenHash' => hash('sha256', $matches[1]),
            ]);

        if ($session !== null) {
            $session->revoke();
            $this->entityManager->flush();
        }

        return new JsonResponse([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    private function userData(User $user): array
    {
        return [
            'id' => $user->getId(),
            'fullName' => $user->getFullName(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
        ];
    }
}
