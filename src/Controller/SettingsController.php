<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Constraints as Assert; // Import Assert

class SettingsController extends AbstractController
{
    #[Route('/api/settings', name: 'api_settings_update', methods: ['POST'])]
    public function updateSettings(
        Request $request,
        ValidatorInterface $validator
    ): JsonResponse {

        try {
            $data = $request->toArray();
        } catch (\JsonException $e) {
            return $this->json(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }

        $constraint = new Assert\Collection(
            [
            'fields' => [
                'theme' => [
                    new Assert\NotBlank(),
                    new Assert\Choice(['dark', 'light']),
                ],
                'notifications' => new Assert\Collection(
                    [
                    'email' => new Assert\Choice(['daily', 'weekly', 'none']),
                    'push' => new Assert\Type('bool'),
                    ]
                ),
                'language' => new Assert\Required(
                    [
                    new Assert\NotBlank(),
                    new Assert\Choice(['en', 'fr', 'de']),
                    ]
                ),
            ],
            'allowExtraFields' => false,
            'missingFieldsMessage' => 'The field {{ field }} is missing.',
            'extraFieldsMessage' => 'The field {{ field }} is not allowed.',
            ]
        );

        $violations = $validator->validate($data, $constraint);

        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = $violation->getPropertyPath() . ': ' . $violation->getMessage();
            }
            return $this->json(
                ['title' => 'Validation Failed', 'errors' => $errors],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        return $this->json(
            ['message' => 'Settings updated successfully!'],
            Response::HTTP_OK
        );
    }
}
