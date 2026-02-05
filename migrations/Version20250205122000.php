<?php
declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250205122000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create notes table for Note entity';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('notes');
        $table->addColumn('id', 'integer', ['autoincrement' => true, 'notnull' => true]);
        $table->addColumn('title', 'string', ['length' => 255, 'notnull' => true]);
        $table->addColumn('content', 'text', ['notnull' => true]);
        $table->addColumn('category', 'string', ['length' => 100, 'notnull' => true]);
        $table->addColumn('status', 'string', ['length' => 20, 'notnull' => true, 'default' => 'new']);
        $table->addColumn('user_id', 'integer', ['notnull' => true]);
        $table->addColumn('created_at', 'datetime_immutable', ['notnull' => true]);
        $table->addColumn('updated_at', 'datetime_immutable', ['notnull' => true]);
        $table->setPrimaryKey(['id']);
        $table->addIndex(['user_id'], 'IDX_NOTES_USER_ID');

        $tableUsers = $schema->getTable('users');
        $table->addForeignKeyConstraint($tableUsers, ['user_id'], ['id'], ['onDelete' => 'CASCADE'], 'FK_NOTES_USER_ID');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('notes');
    }
}

