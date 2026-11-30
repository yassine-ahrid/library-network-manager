<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity]
#[ORM\Table(name: 'members')]
class Member
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    public readonly string $fullName;

    #[ORM\Column(length: 254, unique: true)]
    public readonly string $email;

    public function __construct(
        string $fullName,
        string $email,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public readonly MembershipPlan $membershipPlan,
    ) {
        $fullName = trim($fullName);
        if ($fullName === '' || mb_strlen($fullName) > 120) {
            throw new InvalidArgumentException('Le nom de l’adhérent doit contenir entre 1 et 120 caractères.');
        }

        $email = strtolower(trim($email));
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('L’adresse e-mail de l’adhérent est invalide.');
        }

        $this->fullName = $fullName;
        $this->email = $email;
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
