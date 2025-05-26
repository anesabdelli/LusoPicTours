<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserProfileFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Controller managing user profile operations.
 *
 * This controller handles the display and editing of user profiles,
 * including profile picture uploads and updates.
 */
#[IsGranted('ROLE_USER')]
class UserProfileController extends AbstractController
{
    private SluggerInterface $slugger;

    /**
     * Constructor to inject the SluggerInterface dependency.
     *
     * @param SluggerInterface $slugger Service to generate safe filenames
     */
    public function __construct(SluggerInterface $slugger)
    {
        $this->slugger = $slugger;
    }

    /**
     * Displays the user's profile information.
     *
     * @return Response The rendered response with user profile data
     */
    #[Route('/my-profile', name: 'app_profile')]
    public function index(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $professionalProfile = $user->getProfessionalProfile();

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'professionalProfile' => $professionalProfile,
        ]);
    }

    /**
     * Handles the editing of the user's profile information.
     *
     * @param Request                $request           The HTTP request object containing form data
     * @param EntityManagerInterface $em                Doctrine entity manager to persist changes
     *
     * @return Response The rendered response or redirect after form submission
     *
     * @throws AccessDeniedHttpException If the user is not authorized
     */
    #[Route('/my-profile/edit', name: 'app_user_profile_edit')]
    public function edit(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createForm(UserProfileFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Handle profile picture upload
            $imageFile = $form->get('profilePicture')->getData();

            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $this->slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();

                try {
                    $imageFile->move(
                        $this->getParameter('profile_pictures_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    $this->addFlash('error', 'Failed to upload profile picture.');
                    // Optionally log error here
                }

                $user->setProfilePicture($newFilename);
            }

            $em->flush();
            $this->addFlash('success', 'Your profile has been updated successfully.');
            return $this->redirectToRoute('app_profile');
        }

        return $this->render('profile/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Deletes the user's profile picture.
     *
     * @param Request                $request The HTTP request object containing CSRF token
     * @param EntityManagerInterface $em      Doctrine entity manager to persist changes
     *
     * @return Response Redirect to the edit profile page after deletion
     *
     * @throws AccessDeniedHttpException If the user is not authorized
     */
    #[Route('/my-profile/delete-picture', name: 'app_user_profile_delete_picture', methods: ['POST'])]
    public function deleteProfilePicture(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($this->isCsrfTokenValid('delete_picture', $request->request->get('_token'))) {
            if ($user->getProfilePicture()) {
                // Optionally delete the file from the server
                $filePath = $this->getParameter('profile_pictures_directory') . '/' . $user->getProfilePicture();
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                $user->setProfilePicture(null);
                $em->flush();
                $this->addFlash('success', 'Your profile picture has been deleted.');
            } else {
                $this->addFlash('info', 'No profile picture to delete.');
            }
        }

        return $this->redirectToRoute('app_user_profile_edit');
    }
}