<?php

declare(strict_types=1);

namespace App\Circulation;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class LoanTerms
{
    public function __construct(public int $maximumActiveLoans, public int $loanDays)
    {
        if ($maximumActiveLoans < 1 || $loanDays < 1) {
            throw new InvalidArgumentException('Le quota et la durée de prêt doivent être positifs.');
        }
    }

    public function allowsBorrowing(int $activeLoans): bool
    {
        if ($activeLoans < 0) {
            throw new InvalidArgumentException('Le nombre de prêts en cours ne peut pas être négatif.');
        }

        return $activeLoans < $this->maximumActiveLoans;
    }

    public function dueAt(DateTimeImmutable $borrowedAt): DateTimeImmutable
    {
        return $borrowedAt->add(new DateInterval(sprintf('P%dD', $this->loanDays)));
    }
}
