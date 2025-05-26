<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Class UserEnabledChecker
 *
 * Checks user account status before and after authentication, ensuring the account is verified.
 */
class UserEnabledChecker implements UserCheckerInterface
{
    /**
     * Checks the user account status before authentication.
     *
     * @param UserInterface $user The user to check.
     *
     * @throws CustomUserMessageAccountStatusException If the account is not verified.
     */
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof User) {
            return;
        }

        if (!$user->isVerified()) {
            throw new CustomUserMessageAccountStatusException(
                'Your account is not verified yet. A new activation link will be sent shortly.'
            );
        }
    }

    /**
     * Checks the user account status after authentication.
     *
     * Currently, no additional checks are performed post-authentication.
     *
     * @param UserInterface $user The user to check.
     */
    public function checkPostAuth(UserInterface $user): void
    {
        // Optional: Add post-authentication checks if needed
    }
}