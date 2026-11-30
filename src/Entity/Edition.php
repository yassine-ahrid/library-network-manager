<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'editions')]
class Edition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public readonly Work $work,
        #[ORM\Column(length: 120)]
        public readonly string $publisher,
        #[ORM\Column(length: 13, unique: true, nullable: true)]
        public readonly ?string $isbn,
    ) {
    }
}
