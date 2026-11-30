<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Branch;
use App\Entity\Edition;
use App\Entity\LibraryCopy;
use App\Entity\Work;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:catalog:seed', description: 'Charge un petit catalogue de démonstration sur une base vide.')]
final class SeedCatalogCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $entities)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->entities->getRepository(Branch::class)->count([]) > 0) {
            $output->writeln('Le catalogue contient déjà des données.');

            return Command::SUCCESS;
        }

        $centre = new Branch('Médiathèque Centre');
        $port = new Branch('Médiathèque du Port');
        $this->entities->persist($centre);
        $this->entities->persist($port);

        $titles = [
            ['Le Tour du monde en quatre-vingts jours', 'Livre'],
            ['Les Misérables', 'Livre'],
            ['Carnet du Souss', 'Bande dessinée'],
            ['Histoires de la côte', 'DVD'],
        ];
        foreach ($titles as $index => [$title, $medium]) {
            $work = new Work($title, $medium);
            $edition = new Edition($work, 'Édition de démonstration', null);
            $this->entities->persist($work);
            $this->entities->persist($edition);
            $this->entities->persist(new LibraryCopy($edition, $centre, 'CENTRE-' . ($index + 1)));
            $this->entities->persist(new LibraryCopy($edition, $port, 'PORT-' . ($index + 1)));
        }
        $this->entities->flush();
        $output->writeln('Deux médiathèques et huit exemplaires chargés.');

        return Command::SUCCESS;
    }
}
