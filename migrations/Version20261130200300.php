<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130200300 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute les formules d’abonnement et leurs paramètres de prêt.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $plans = $schema->createTable('membership_plans');
        $plans->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $plans->addColumn('name', Types::STRING, ['length' => 80]);
        $plans->addColumn('maximum_active_loans', Types::INTEGER);
        $plans->addColumn('loan_days', Types::INTEGER);
        $plans->setPrimaryKey(['id']);
        $plans->addUniqueIndex(['name']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('membership_plans');
    }
}
