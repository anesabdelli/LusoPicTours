<?php

namespace App\Controller;

use ApiPlatform\Metadata\UrlGeneratorInterface;
use App\Form\ResetPasswordFormType;
use App\Form\ResetPasswordRequestFormType;
use App\Repository\UserRepository;
use App\Service\JWTService;
use App\Service\SendEmailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Class AuthenticationController
 *
 * Handles user authentication processes, including login, logout, and password reset functionalities.
 */
class AuthenticationController extends AbstractController
{
    /**
     * Displays the login form and handles login errors.
     *
     * @param AuthenticationUtils $authenticationUtils Service to retrieve login errors and last username.
     *
     * @return Response The rendered login page.
     */
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Uncomment to redirect authenticated users
        // if ($this->getUser()) {
        //     return $this->redirectToRoute('target_path');
        // }

        // Get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();
        // Last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    /**
     * Handles user logout.
     *
     * This method is intercepted by the firewall's logout key and does not need implementation.
     *
     * @throws \LogicException Always thrown to be intercepted by the firewall.
     */
    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    /**
     * Handles the password reset request process by sending a reset link to the user's email.
     *
     * @param Request          $request         The HTTP request object.
     * @param UserRepository   $userRepository  Repository to find user entities.
     * @param JWTService       $jwt             Service to generate JWT tokens.
     * @param SendEmailService $mail            Service to send emails.
     *
     * @return Response The rendered page or redirect after submission.
     */
    #[Route(path: '/forgotten-password', name: 'forgotten_password')]
    public function forgottenPassword(
        Request $request,
        UserRepository $userRepository,
        JWTService $jwt,
        SendEmailService $mail
    ): Response
    {
        $form = $this->createForm(ResetPasswordRequestFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Find the user by email
            $user = $userRepository->findOneByEmail($form->get('email')->getData());

            // If user exists, send a reset email
            if ($user) {
                // Generate JWT token
                $header = [
                    'typ' => 'JWT',
                    'alg' => 'HS256'
                ];
                $payload = [
                    'user_id' => $user->getId()
                ];
                $token = $jwt->generate($header, $payload, $this->getParameter('app.jwtsecret'));

                // Generate the reset password URL
                $url = $this->generateUrl('reset_password', ['token' => $token], UrlGeneratorInterface::ABS_URL);

                // Send the email
                $mail->send(
                    'no-reply@lusopictours.test',
                    $user->getEmail(),
                    'Password Recovery - LusoPicTours',
                    'password_reset',
                    compact('user', 'url')
                );

                $this->addFlash('success', 'Email sent successfully.');
                return $this->redirectToRoute('app_login');
            }

            // If user not found, show an error
            $this->addFlash('danger', 'An error occurred.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/reset_password_request.html.twig', [
            'requestPassForm' => $form,
        ]);
    }

    /**
     * Handles the password reset process using a provided JWT token.
     *
     * @param string                      $token           The JWT token for verification.
     * @param JWTService                  $jwt             Service to validate JWT tokens.
     * @param UserRepository              $userRepository  Repository to find user entities.
     * @param Request                     $request         The HTTP request object.
     * @param UserPasswordHasherInterface $passwordHasher  Service to hash passwords.
     * @param EntityManagerInterface      $entityManager   Doctrine entity manager.
     *
     * @return Response The rendered page or redirect after submission.
     */
    #[Route(path: '/forgotten-password/{token}', name: 'reset_password')]
    public function resetPassword(
        $token,
        JWTService $jwt,
        UserRepository $userRepository,
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response
    {
        // Verify the token's validity
        if ($jwt->isValid($token) && !$jwt->isExpired($token) && $jwt->check($token, $this->getParameter('app.jwtsecret'))) {
            // Token is valid, retrieve the user
            $payload = $jwt->getPayload($token);
            $user = $userRepository->find($payload['user_id']);

            if ($user) {
                $form = $this->createForm(ResetPasswordFormType::class);
                $form->handleRequest($request);

                if ($form->isSubmitted() && $form->isValid()) {
                    // Update the user's password
                    $user->setPassword(
                        $passwordHasher->hashPassword($user, $form->get('password')->getData())
                    );
                    $entityManager->flush();

                    $this->addFlash('success', 'Your password has been successfully changed.');
                    return $this->redirectToRoute('app_login');
                }

                return $this->render('security/reset_password.html.twig', [
                    'passForm' => $form, // Ensure this matches the template variable
                ]);
            }
        }

        $this->addFlash('danger', 'The token is invalid or has expired.');
        return $this->redirectToRoute('app_home');
    }
}