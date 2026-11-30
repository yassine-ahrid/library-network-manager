<?php

declare(strict_types=1);

namespace App\Entity;

use App\Circulation\LoanTerms;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity]
#[ORM\Table(name: 'membership_plans')]
class MembershipPlan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80, unique: true)]
    public readonly string $name;

    #[ORM\Column]
    private readonly int $maximumActiveLoans;

    #[ORM\Column]
    private readonly int $loanDays;

    public function __construct(string $name, LoanTerms $terms)
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 80) {
            throw new InvalidArgumentException('Le nom de la formule doit contenir entre 1 et 80 caractères.');
        }

        $this->name = $name;
        $this->maximumActiveLoans = $terms->maximumActiveLoans;
        $this->loanDays = $terms->loanDays;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function loanTerms(): LoanTerms
    {
        return new LoanTerms($this->maximumActiveLoans, $this->loanDays);
    }
}
