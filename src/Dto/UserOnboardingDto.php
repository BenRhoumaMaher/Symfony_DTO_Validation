<?php

namespace App\Dto;

use App\Validator\OnboardingGroups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\GroupSequenceProviderInterface;

#[Assert\GroupSequenceProvider]
class UserOnboardingDto implements GroupSequenceProviderInterface
{
    public const TYPE_INDIVIDUAL = 'individual';
    public const TYPE_CORPORATE = 'corporate';

    public function __construct(
        #[Assert\NotBlank(groups: [OnboardingGroups::DEFAULT])]
        #[Assert\Email(
            message: 'The email {{ value }} is not a valid email.',
            groups: [OnboardingGroups::DEFAULT]
        )]
        public readonly ?string $email,
        #[Assert\NotBlank(groups: [OnboardingGroups::DEFAULT])]
        #[Assert\Length(
            min: 8,
            minMessage: 'Your password must be at least {{ limit }} characters long',
            groups: [OnboardingGroups::DEFAULT]
        )]
        #[Assert\Regex(
            pattern: '/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d).+$/',
            message: 'Password must contain one uppercase, one lowercase, and one number.',
            groups: [OnboardingGroups::DEFAULT]
        )]
        public readonly ?string $password,
        #[Assert\NotBlank(groups: [OnboardingGroups::DEFAULT])]
        #[Assert\Choice(
            choices: [self::TYPE_INDIVIDUAL, self::TYPE_CORPORATE],
            groups: [OnboardingGroups::DEFAULT]
        )]
        public readonly ?string $accountType,
        #[Assert\NotBlank(groups: [OnboardingGroups::DEFAULT])]
        public readonly ?string $name,
        #[Assert\NotBlank(
            message: 'Company name is required',
            groups: [OnboardingGroups::CORPORATE]
        )]
        #[Assert\Length(
            min: 2,
            minMessage: 'Company name must be at least 2 characters long',
            groups: [OnboardingGroups::CORPORATE]
        )]
        public readonly ?string $companyName
    ) {
    }

    public function getGroupSequence(): array
    {
        $sequence = [OnboardingGroups::DEFAULT];

        if ($this->accountType === self::TYPE_CORPORATE) {
            $sequence[] = OnboardingGroups::CORPORATE;
        } elseif ($this->accountType === self::TYPE_INDIVIDUAL) {
            $sequence[] = OnboardingGroups::INDIVIDUAL;
        }

        return $sequence;
    }
}
