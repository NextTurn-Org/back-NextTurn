<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202083024 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Unicité de l\'email et du pseudo (inscription)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE UNIQUE INDEX UNIQ_USER_EMAIL ON "user" (email)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_USER_DETAILS_DISPLAY_NAME ON user_details (display_name)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_USER_EMAIL');
        $this->addSql('DROP INDEX UNIQ_USER_DETAILS_DISPLAY_NAME');
    }
}
