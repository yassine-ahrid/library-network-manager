<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use DomainException;

#[ORM\Entity]
#[ORM\Table(name: 'loans')]
#[ORM\Index(name: 'idx_loans_member_returned_at', columns: ['member_id', 'returned_at'])]
class Loan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'active_copy_id', unique: true, nullable: true)]
    private ?LibraryCopy $activeCopy;

    #[ORM\Column]
    public readonly DateTimeImmutable $borrowedAt;

    #[ORM\Column]
    private DateTimeImmutable $dueAt;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $returnedAt = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public readonly Member $member,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public readonly LibraryCopy $copy,
        DateTimeImmutable $borrowedAt,
    ) {
        $this->activeCopy = $copy;
        // Doctrine relit ces dates dans le fuseau PHP, car les colonnes n’en stockent pas.
        $storageTimezone = new DateTimeZone(date_default_timezone_get());
        $this->borrowedAt = $borrowedAt->setTimezone($storageTimezone);
        $this->dueAt = $member->membershipPlan->loanTerms()->dueAt($borrowedAt)->setTimezone($storageTimezone);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDueAt(): DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function getReturnedAt(): ?DateTimeImmutable
    {
        return $this->returnedAt;
    }

    public function returnAt(DateTimeImmutable $returnedAt): void
    {
        if ($this->returnedAt !== null) {
            throw new DomainException('Ce prêt est déjà clôturé.');
        }
        if ($returnedAt < $this->borrowedAt) {
            throw new DomainException('Le retour ne peut pas précéder le début du prêt.');
        }

        $this->returnedAt = $returnedAt->setTimezone($this->borrowedAt->getTimezone());
        $this->activeCopy = null;
    }
}
