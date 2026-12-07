<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AccessToken;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

final class AccessTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getUserBadgeFrom(string $accessToken): UserBadge
    {
        // Buscamos la sesión a partir del hash del token recibido.
        $session = $this->entityManager
            ->getRepository(AccessToken::class)
            ->findOneBy([
                'tokenHash' => hash('sha256', $accessToken),
            ]);

        // No permitimos sesiones vencidas, revocadas o inexistentes.
        if ($session === null || !$session->isValid()) {
            throw new BadCredentialsException(
                'La sesión no es válida o ha expirado.'
            );
        }

        return new UserBadge(
            $session->getUser()->getUserIdentifier()
        );
    }
}
