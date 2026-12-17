<?php

declare(strict_types=1);

namespace App\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Exception;

#[ORM\Entity]
class Comedy
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $title;

    #[ORM\Column(type: 'text')]
    private string $description;

    #[ORM\Column]
    private int $year;

    #[ORM\Column]
    private int $duration;

    #[ORM\Column(type: 'decimal', precision: 3, scale: 1)]
    private string $rating;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $poster = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Director $director;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Subgenre $subgenre;

    public function __construct(
        string $title,
        string $description,
        int $year,
        int $duration,
        float $rating,
        Director $director,
        Subgenre $subgenre
    ) {
        $this->update($title, $description, $year, $duration, $rating, $director, $subgenre);
    }

    public function update(
        string $title,
        string $description,
        int $year,
        int $duration,
        float $rating,
        Director $director,
        Subgenre $subgenre
    ): void {
        if ($title === '' || mb_strlen($title) > 150) {
            throw new Exception('Введите название от 1 до 150 символов.');
        }

        if ($description === '' || mb_strlen($description) > 5000) {
            throw new Exception('Введите описание от 1 до 5000 символов.');
        }

        $currentYear = (int) (new DateTime())->format('Y');
        if ($year < 1888 || $year > $currentYear) {
            throw new Exception('Укажите год от 1888 до ' . $currentYear . '.');
        }

        if ($duration < 1 || $duration > 10000) {
            throw new Exception('Укажите длительность от 1 до 10000 минут.');
        }

        if (!is_finite($rating) || $rating < 0 || $rating > 10) {
            throw new Exception('Оценка должна быть от 0 до 10.');
        }

        $this->title = $title;
        $this->description = $description;
        $this->year = $year;
        $this->duration = $duration;
        $this->rating = number_format($rating, 1, '.', '');
        $this->director = $director;
        $this->subgenre = $subgenre;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getYear(): int
    {
        return $this->year;
    }

    public function getDuration(): int
    {
        return $this->duration;
    }

    public function getRating(): string
    {
        return $this->rating;
    }

    public function getPoster(): ?string
    {
        return $this->poster;
    }

    public function setPoster(string $poster): void
    {
        $this->poster = $poster;
    }

    public function getDirector(): Director
    {
        return $this->director;
    }

    public function getSubgenre(): Subgenre
    {
        return $this->subgenre;
    }
}
