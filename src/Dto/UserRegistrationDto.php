<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class UserRegistrationDto
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Email(message: 'The email {{ value }} is not a valid email.')]
        public readonly ?string $email,

        #[Assert\NotBlank]
        #[Assert\Length(min: 8, minMessage: 'Your password must be at least {{ limit }} characters long')]
        #[Assert\Regex(
            pattern: '/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d).+$/',
            message: 'Password must contain at least one uppercase letter, one lowercase letter, and one number.'
        )]
        public readonly ?string $password,
    ) {
    }
}
