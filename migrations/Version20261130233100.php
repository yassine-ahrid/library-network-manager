<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130233100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute les prêts, les dates de retour et l’unicité du prêt actif par exemplaire.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $loans = $schema->createTable('loans');
        $loans->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $loans->addColumn('member_id', Types::INTEGER);
        $loans->addColumn('copy_id', Types::INTEGER);
        // Le retour libère ce lien, mais conserve copy_id dans l’historique.
        $loans->addColumn('active_copy_id', Types::INTEGER, ['notnull' => false]);
        $loans->addColumn('borrowed_at', Types::DATETIME_IMMUTABLE);
        $loans->addColumn('due_at', Types::DATETIME_IMMUTABLE);
        $loans->addColumn('returned_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $loans->setPrimaryKey(['id']);
        $loans->addIndex(['member_id', 'returned_at'], 'idx_loans_member_returned_at');
        $loans->addUniqueIndex(['active_copy_id']);
        $loans->addForeignKeyConstraint('members', ['member_id'], ['id']);
        $loans->addForeignKeyConstraint('library_copies', ['copy_id'], ['id']);
        $loans->addForeignKeyConstraint('library_copies', ['active_copy_id'], ['id']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('loans');
    }
}
