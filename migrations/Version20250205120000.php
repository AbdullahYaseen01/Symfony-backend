<?php
declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * User entity: id, email, password, isVerified, verificationToken, createdAt, roles
 */
final class Version20250205120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create users table for User entity';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('users');
        $table->addColumn('id', 'integer', ['autoincrement' => true, 'notnull' => true]);
        $table->addColumn('email', 'string', ['length' => 180, 'notnull' => true]);
        $table->addColumn('password', 'string', ['length' => 255, 'notnull' => true]);
        $table->addColumn('is_verified', 'boolean', ['default' => false, 'notnull' => true]);
        $table->addColumn('verification_token', 'string', ['length' => 100, 'notnull' => false]);
        $table->addColumn('created_at', 'datetime_immutable', ['notnull' => true]);
        $table->addColumn('roles', 'json', ['notnull' => true]);
        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['email'], 'UNIQ_1483A5E9E7927C74');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('users');
    }
}
