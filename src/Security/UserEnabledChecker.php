<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserEnabledChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof User) {
            return;
        }

        if (!$user->isVerified()) {
            // Empêche la connexion et renvoie un message lisible
            throw new CustomUserMessageAccountStatusException(
                'Your account is not verified yet. A new activation link will be sent shortly.'
            );
        }
    }

    public function checkPostAuth(UserInterface $user): void
    {
        // Optionnel : à utiliser si tu veux faire des vérifs après l'authentification // TODO
    }
}
