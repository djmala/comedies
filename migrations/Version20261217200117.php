<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217200117 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Создание таблиц каталога комедий';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE comedy (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(150) NOT NULL, description LONGTEXT NOT NULL, year INT NOT NULL, duration INT NOT NULL, rating NUMERIC(3, 1) NOT NULL, poster VARCHAR(50) DEFAULT NULL, director_id INT NOT NULL, subgenre_id INT NOT NULL, INDEX IDX_8BD87DE5899FB366 (director_id), INDEX IDX_8BD87DE549066E96 (subgenre_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE director (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE subgenre (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE comedy ADD CONSTRAINT FK_8BD87DE5899FB366 FOREIGN KEY (director_id) REFERENCES director (id)');
        $this->addSql('ALTER TABLE comedy ADD CONSTRAINT FK_8BD87DE549066E96 FOREIGN KEY (subgenre_id) REFERENCES subgenre (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE comedy DROP FOREIGN KEY FK_8BD87DE5899FB366');
        $this->addSql('ALTER TABLE comedy DROP FOREIGN KEY FK_8BD87DE549066E96');
        $this->addSql('DROP TABLE comedy');
        $this->addSql('DROP TABLE director');
        $this->addSql('DROP TABLE subgenre');
    }
}
