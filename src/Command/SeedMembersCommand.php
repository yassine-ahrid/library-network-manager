<?php

declare(strict_types=1);

namespace App\Command;

use App\Circulation\LoanTerms;
use App\Entity\Member;
use App\Entity\MembershipPlan;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:members:seed', description: 'Ajoute des formules et des adhérents de démonstration.')]
final class SeedMembersCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $entities)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $plans = $this->entities->getRepository(MembershipPlan::class);
        $members = $this->entities->getRepository(Member::class);
        $examples = [
            ['Découverte (démo)', 3, 14, 'Adhérent Découverte', 'decouverte@example.test'],
            ['Étendue (démo)', 6, 28, 'Adhérent Étendue', 'etendue@example.test'],
        ];
        $createdPlans = 0;
        $createdMembers = 0;

        foreach ($examples as [$planName, $quota, $days, $memberName, $email]) {
            $plan = $plans->findOneBy(['name' => $planName]);
            if ($plan === null) {
                $plan = new MembershipPlan($planName, new LoanTerms($quota, $days));
                $this->entities->persist($plan);
                ++$createdPlans;
            }

            if ($members->findOneBy(['email' => $email]) === null) {
                $this->entities->persist(new Member($memberName, $email, $plan));
                ++$createdMembers;
            }
        }

        $this->entities->flush();
        $output->writeln(sprintf('%d formule(s) et %d adhérent(s) ajouté(s).', $createdPlans, $createdMembers));

        return Command::SUCCESS;
    }
}
