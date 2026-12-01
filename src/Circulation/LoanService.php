<?php

declare(strict_types=1);

namespace App\Circulation;

use App\Entity\LibraryCopy;
use App\Entity\Loan;
use App\Entity\Member;
use DateTimeImmutable;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;

final class LoanService
{
    public function __construct(private readonly EntityManagerInterface $entities)
    {
    }

    public function borrow(int $memberId, int $copyId, DateTimeImmutable $borrowedAt): Loan
    {
        return $this->entities->getConnection()->transactional(function () use ($memberId, $copyId, $borrowedAt): Loan {
            // Tous les emprunts verrouillent d’abord l’adhérent, puis l’exemplaire.
            $member = $this->entities->find(Member::class, $memberId, LockMode::PESSIMISTIC_WRITE);
            if ($member === null) {
                throw new DomainException('Adhérent introuvable.');
            }
            $copy = $this->entities->find(LibraryCopy::class, $copyId, LockMode::PESSIMISTIC_WRITE);
            if ($copy === null) {
                throw new DomainException('Exemplaire introuvable.');
            }

            $terms = $member->membershipPlan->loanTerms();
            $activeLoanIds = $this->entities->createQueryBuilder()
                ->select('loan.id')
                ->from(Loan::class, 'loan')
                ->where('loan.member = :member')
                ->andWhere('loan.returnedAt IS NULL')
                ->setParameter('member', $member)
                ->setMaxResults($terms->maximumActiveLoans)
                ->getQuery()
                ->setLockMode(LockMode::PESSIMISTIC_READ)
                ->getSingleColumnResult();
            if (!$terms->allowsBorrowing(count($activeLoanIds))) {
                throw new DomainException('Le quota de prêts de cet adhérent est atteint.');
            }

            $activeCopyLoanIds = $this->entities->createQueryBuilder()
                ->select('loan.id')
                ->from(Loan::class, 'loan')
                ->where('loan.activeCopy = :copy')
                ->setParameter('copy', $copy)
                ->setMaxResults(1)
                ->getQuery()
                ->setLockMode(LockMode::PESSIMISTIC_READ)
                ->getSingleColumnResult();
            if ($activeCopyLoanIds !== []) {
                throw new DomainException('Cet exemplaire est déjà prêté.');
            }

            $loan = new Loan($member, $copy, $borrowedAt);
            $this->entities->persist($loan);
            $this->entities->flush();

            return $loan;
        });
    }

    public function returnLoan(int $loanId, DateTimeImmutable $returnedAt): void
    {
        $this->entities->getConnection()->transactional(function () use ($loanId, $returnedAt): void {
            // Une projection verrouille la ligne sans réhydrater les champs en lecture seule.
            $state = $this->entities->createQueryBuilder()
                ->select('loan.returnedAt AS returnedAt')
                ->from(Loan::class, 'loan')
                ->where('loan.id = :id')
                ->setParameter('id', $loanId)
                ->getQuery()
                ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                ->getOneOrNullResult(AbstractQuery::HYDRATE_ARRAY);
            if ($state !== null && $state['returnedAt'] !== null) {
                throw new DomainException('Ce prêt est déjà clôturé.');
            }

            $loan = $state === null ? null : $this->entities->find(Loan::class, $loanId);
            if ($loan === null) {
                throw new DomainException('Prêt introuvable.');
            }

            $loan->returnAt($returnedAt);
            $this->entities->flush();
        });
    }
}
