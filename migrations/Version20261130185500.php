<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130185500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crée le catalogue partagé par les deux médiathèques.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $branches = $schema->createTable('branches');
        $branches->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $branches->addColumn('name', Types::STRING, ['length' => 100]);
        $branches->setPrimaryKey(['id']);
        $branches->addUniqueIndex(['name']);

        $works = $schema->createTable('works');
        $works->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $works->addColumn('title', Types::STRING, ['length' => 180]);
        $works->addColumn('medium', Types::STRING, ['length' => 24]);
        $works->setPrimaryKey(['id']);

        $editions = $schema->createTable('editions');
        $editions->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $editions->addColumn('work_id', Types::INTEGER);
        $editions->addColumn('publisher', Types::STRING, ['length' => 120]);
        $editions->addColumn('isbn', Types::STRING, ['length' => 13, 'notnull' => false]);
        $editions->setPrimaryKey(['id']);
        $editions->addForeignKeyConstraint('works', ['work_id'], ['id']);
        $editions->addUniqueIndex(['isbn']);

        $copies = $schema->createTable('library_copies');
        $copies->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $copies->addColumn('edition_id', Types::INTEGER);
        $copies->addColumn('branch_id', Types::INTEGER);
        $copies->addColumn('barcode', Types::STRING, ['length' => 30]);
        $copies->setPrimaryKey(['id']);
        $copies->addForeignKeyConstraint('editions', ['edition_id'], ['id']);
        $copies->addForeignKeyConstraint('branches', ['branch_id'], ['id']);
        $copies->addUniqueIndex(['barcode']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('library_copies');
        $schema->dropTable('editions');
        $schema->dropTable('works');
        $schema->dropTable('branches');
    }
}
