<?php

namespace App\Security;

use App\Repository\UserRepository;
use App\Service\JWTService;
use App\Service\SendEmailService;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Component\Security\Http\Util\TargetPathTrait;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * Class UserAuthentication
 *
 * Custom authenticator for handling user login, including verification checks and post-authentication actions.
 */
class UserAuthentication extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const LOGIN_ROUTE = 'app_login';

    /**
     * UserAuthentication constructor.
     *
     * @param UrlGeneratorInterface  $urlGenerator      URL generator for redirects.
     * @param JWTService             $jwtService        Service to generate JWT tokens.
     * @param SendEmailService       $sendEmailService  Service to send emails.
     * @param ParameterBagInterface  $parameterBag      Parameter bag for accessing app parameters.
     * @param UserRepository         $userRepository    Repository to find user entities.
     */
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private JWTService $jwtService,
        private SendEmailService $sendEmailService,
        private ParameterBagInterface $parameterBag,
        private UserRepository $userRepository
    ) {}

    /**
     * Authenticates the user by creating a passport with credentials and badges.
     *
     * @param Request $request The HTTP request object.
     *
     * @return Passport The authentication passport.
     */
    public function authenticate(Request $request): Passport
    {
        $email = $request->getPayload()->getString('email');
        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $email);

        return new Passport(
            new UserBadge($email),
            new PasswordCredentials($request->getPayload()->getString('password')),
            [
                new CsrfTokenBadge('authenticate', $request->getPayload()->getString('_csrf_token')),
                new RememberMeBadge(),
            ]
        );
    }

    /**
     * Handles successful authentication by redirecting to the target path or homepage.
     *
     * @param Request        $request      The HTTP request object.
     * @param TokenInterface $token        The authentication token.
     * @param string         $firewallName The name of the firewall.
     *
     * @return Response|null The redirect response or null.
     */
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        if ($targetPath = $this->getTargetPath($request->getSession(), $firewallName)) {
            return new RedirectResponse($targetPath);
        }
        return new RedirectResponse($this->urlGenerator->generate('app_home'));
    }

    /**
     * Handles authentication failure, including resending verification emails if the account is not verified.
     *
     * @param Request                $request   The HTTP request object.
     * @param AuthenticationException $exception The authentication exception.
     *
     * @return Response The redirect response.
     */
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        // Check if the failure is due to the account not being verified
        if ($exception instanceof CustomUserMessageAccountStatusException) {
            $email = $request->getSession()->get(SecurityRequestAttributes::LAST_USERNAME);
            $user = $this->userRepository->findOneBy(['email' => $email]);

            if ($user) {
                // Generate a new JWT token for account activation
                $header = ['typ' => 'JWT', 'alg' => 'HS256'];
                $payload = ['user_id' => $user->getId()];
                $token = $this->jwtService->generate($header, $payload, $this->parameterBag->get('app.jwtsecret'), 30);

                // Resend the activation email
                $this->sendEmailService->send(
                    'no-reply@lusopictours.test',
                    $user->getEmail(),
                    'Activate Your LusoPicTours Account',
                    'activateAccount',
                    compact('user', 'token')
                );
            }

            $request->getSession()->getFlashBag()->add(
                'danger',
                'Your account is not verified. A new activation link has been sent to your email.'
            );
            return new RedirectResponse($this->urlGenerator->generate('app_login'));
        }

        $request->getSession()->getFlashBag()->add('danger', $exception->getMessageKey());
        return new RedirectResponse($this->urlGenerator->generate('app_login'));
    }

    /**
     * Returns the URL for the login page.
     *
     * @param Request $request The HTTP request object.
     *
     * @return string The login URL.
     */
    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }
}