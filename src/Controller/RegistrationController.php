<?php

namespace App\Controller;

use App\Entity\User;
use App\Dto\UserRegistrationDto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Dto\UserOnboardingDto;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RegistrationController extends AbstractController
{
    #[Route('/api/register', name: 'api_register', methods: ['POST'])]
    public function register(
        #[MapRequestPayload] UserOnboardingDto $dto,
        EntityManagerInterface $em,
    ): JsonResponse {

        $user = new User();
        $user->setEmail($dto->email);
        $user->setName($dto->name);
        $user->setAccountType($dto->accountType);
        $user->setPassword($dto->password);
        if ($dto->companyName) {
            $user->setCompanyName($dto->companyName);
        }
        $em->persist($user);
        $em->flush();

        return new JsonResponse(
            ['message' => 'User registered successfully!'], Response::HTTP_CREATED);
    }
}
