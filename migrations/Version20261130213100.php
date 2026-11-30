<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130213100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute les adhérents et les rattache à une formule d’abonnement.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $members = $schema->createTable('members');
        $members->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $members->addColumn('full_name', Types::STRING, ['length' => 120]);
        $members->addColumn('email', Types::STRING, ['length' => 254]);
        $members->addColumn('membership_plan_id', Types::INTEGER);
        $members->setPrimaryKey(['id']);
        $members->addUniqueIndex(['email']);
        $members->addForeignKeyConstraint('membership_plans', ['membership_plan_id'], ['id']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('members');
    }
}
