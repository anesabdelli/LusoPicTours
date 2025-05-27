<?php

namespace App\Controller\pro;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/pro')]
#[IsGranted('ROLE_PRO')]
class ProDashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_pro_dashboard')]
    public function index(): Response
    {
        return $this->render('pro/dashboard.html.twig');
    }
}