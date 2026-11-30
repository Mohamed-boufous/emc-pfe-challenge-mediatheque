<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
#[ORM\Table(name: 'library_user')]
#[UniqueEntity('email')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const MEMBER = 'ROLE_MEMBER';
    public const LIBRARIAN = 'ROLE_LIBRARIAN';
    public const ADMIN = 'ROLE_ADMIN';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank, Assert\Email, Assert\Length(max: 180)]
    public string $email = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank, Assert\Length(max: 100)]
    public string $name = '';

    #[ORM\Column(length: 32)]
    #[Assert\Choice([self::MEMBER, self::LIBRARIAN, self::ADMIN])]
    public string $role = self::MEMBER;

    #[ORM\ManyToOne]
    public ?MembershipPlan $plan = null;

    #[ORM\Column(length: 255)]
    private string $passwordHash = '';

    public ?string $plainPassword = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return [$this->role];
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function setPasswordHash(string $hash): void
    {
        $this->passwordHash = $hash;
    }

    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
    }

    public function __toString(): string
    {
        return $this->name;
    }

    #[Assert\Callback]
    public function validatePlan(ExecutionContextInterface $context): void
    {
        if ($this->role === self::MEMBER && $this->plan === null) {
            $context->buildViolation('Choisissez une formule pour cet adhérent.')->atPath('plan')->addViolation();
        }
    }

    public function __serialize(): array
    {
        $data = (array) $this;
        unset($data['plainPassword']);
        $data["\0".self::class."\0passwordHash"] = hash('crc32c', $this->passwordHash);

        return $data;
    }
}
