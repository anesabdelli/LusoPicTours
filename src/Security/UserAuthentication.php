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



class UserAuthentication extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const LOGIN_ROUTE = 'app_login';

    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private JWTService $jwtService,
        private SendEmailService $sendEmailService,
        private ParameterBagInterface $parameterBag, // Inject ParameterBagInterface
        private UserRepository $userRepository
    ){}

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

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        // si l'user a passe tous les checks (y compris le UserCheck) on le redirige vers le target path ou app_home
        if ($targetPath = $this->getTargetPath($request->getSession(), $firewallName)) {
            return new RedirectResponse($targetPath);
        }
        return new RedirectResponse($this->urlGenerator->generate('app_home'));

    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        // Check if the failure is due to the account not being verified
        if ($exception instanceof CustomUserMessageAccountStatusException) {
            // Retrieve the last username stored during authentication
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
                    'Activate your account in LusoPicTours website',
                    'activateAccount',
                    compact('user', 'token')
                );
            }

            // Add flash message and redirect to login
            $request->getSession()->getFlashBag()->add(
                'danger',
                'Your account is not verified. A new validation link has been sent to your email.'
            );
            return new RedirectResponse($this->urlGenerator->generate('app_login'));
        }

        // Default failure handling: add the error message and redirect to login.
        $request->getSession()->getFlashBag()->add('danger', $exception->getMessageKey());
        return new RedirectResponse($this->urlGenerator->generate('app_login'));
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }
}
