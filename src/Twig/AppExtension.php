<?php

namespace App\Twig;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class AppExtension extends AbstractExtension implements GlobalsInterface
{
    private Security $security;
    private UserRepository $userRepository;

    public function __construct(Security $security, UserRepository $userRepository)
    {
        $this->security = $security;
        $this->userRepository = $userRepository;
    }

    public function getGlobals(): array
    {
        $user = $this->security->getUser();
        $isLoggedIn = $user instanceof User;
        $isAdmin = false;
        $isPro = false;

        if ($isLoggedIn) {
            // Use findByRole to check if the current user has the specified role
            $adminUsers = $this->userRepository->findByRole('ROLE_ADMIN');
            $proUsers = $this->userRepository->findByRole('ROLE_PRO');

            $userId = $user->getId();
            $adminUserIds = array_map(fn($u) => $u->getId(), $adminUsers);
            $proUserIds = array_map(fn($u) => $u->getId(), $proUsers);

            $isAdmin = in_array($userId, $adminUserIds);
            $isPro = in_array($userId, $proUserIds) && !$isAdmin; // Pro only if not admin
        }

        return [
            'is_logged_in' => $isLoggedIn,
            'is_admin' => $isAdmin,
            'is_pro' => $isPro,
        ];
    }
}