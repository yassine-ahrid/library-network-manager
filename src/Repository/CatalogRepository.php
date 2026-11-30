<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\LibraryCopy;
use Doctrine\ORM\EntityManagerInterface;

final class CatalogRepository
{
    public function __construct(private readonly EntityManagerInterface $entities)
    {
    }

    /** @return list<array{title: string, medium: string, publisher: string, branch: string, barcode: string}> */
    public function search(string $term): array
    {
        $query = $this->entities->createQueryBuilder()
            ->select('work.title AS title', 'work.medium AS medium', 'edition.publisher AS publisher', 'site.name AS branch', 'copy.barcode AS barcode')
            ->from(LibraryCopy::class, 'copy')
            ->join('copy.edition', 'edition')
            ->join('edition.work', 'work')
            ->join('copy.branch', 'site')
            ->orderBy('work.title', 'ASC')
            ->addOrderBy('copy.barcode', 'ASC')
            ->setMaxResults(100);

        if ($term !== '') {
            $query->andWhere("LOWER(work.title) LIKE :term ESCAPE '!'")
                ->setParameter('term', '%' . strtr(mb_strtolower($term), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%');
        }

        return $query->getQuery()->getArrayResult();
    }
}
