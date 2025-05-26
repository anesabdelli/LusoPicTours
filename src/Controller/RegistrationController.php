<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Security\UserAuthentication;
use App\Service\JWTService;
use App\Service\SendEmailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class RegistrationController
 *
 * Handles user registration and email verification processes, including form handling,
 * password hashing, JWT token generation, and email notification for account activation.
 */
class RegistrationController extends AbstractController
{
    /**
     * Displays and processes the registration form for new users.
     *
     * @param Request                     $request           The HTTP request object.
     * @param UserPasswordHasherInterface $userPasswordHasher Service to hash user passwords.
     * @param Security                    $security          Security context for authentication.
     * @param EntityManagerInterface      $entityManager     Doctrine entity manager.
     * @param JWTService                  $jwt               Service to generate JWT tokens.
     * @param SendEmailService            $mail              Service to send activation emails.
     *
     * @return Response The rendered response or redirect after submission.
     */
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        Security $security,
        EntityManagerInterface $entityManager,
        JWTService $jwt,
        SendEmailService $mail
    ): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            // Hash the user password
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            // Detect the preferred language from the browser
            $preferredLanguage = $request->getPreferredLanguage(['en', 'fr', 'de', 'ar']);
            $user->setLanguage($preferredLanguage ?? 'en'); // Default to English

            $entityManager->persist($user);
            $entityManager->flush();

            // Generate JWT token
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = ['user_id' => $user->getId()];
            $token = $jwt->generate($header, $payload, $this->getParameter('app.jwtsecret'));

            // Send activation email
            $mail->send(
                'no-reply@lusopictours.test',
                $user->getEmail(),
                'Activate your account on LusoPicTours',
                'activateAccount',
                compact('user', 'token')
            );

            $this->addFlash('success', 'User registered successfully. Please check your email to confirm your account.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }

    /**
     * Verifies a user's email address using a provided JWT token.
     *
     * @param string               $token          The JWT token for verification.
     * @param JWTService           $jwt            Service to validate JWT tokens.
     * @param UserRepository       $userRepository Repository to find user entities.
     * @param EntityManagerInterface $em            Doctrine entity manager.
     *
     * @return Response The redirect response after verification.
     */
    #[Route('/verif/{token}', name: 'verify_user')]
    public function verifUser($token, JWTService $jwt, UserRepository $userRepository, EntityManagerInterface $em): Response
    {
        // Check if the token is valid, not expired, and has a correct signature
        if ($jwt->isValid($token) && !$jwt->isExpired($token) && $jwt->check($token, $this->getParameter('app.jwtsecret'))) {
            // Retrieve payload data
            $payload = $jwt->getPayload($token);

            // Fetch the user
            $user = $userRepository->find($payload['user_id']);

            // Verify user exists and is not already activated
            if ($user && !$user->isVerified()) {
                $user->setIsVerified(true);
                $em->flush();

                $this->addFlash('success', 'Account activated successfully.');
                return $this->redirectToRoute('app_home');
            }
        }
        $this->addFlash('danger', 'The token is invalid or has expired.');
        return $this->redirectToRoute('app_login');
    }
}