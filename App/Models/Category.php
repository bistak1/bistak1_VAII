<?php

namespace App\Models;

use Framework\Core\Model;
use Exception;

/**
 * Class Category
 * Represents a vehicle category in the car rental catalog (1:N with Car).
 *
 * @package App\Models
 */
class Category extends Model
{
    protected static ?string $tableName = 'categories';
    protected static ?string $primaryKey = 'id';

    /** @var string[]|null */
    protected static ?array $fillable = [
        'name',
        'description',
    ];

    protected ?int $id = null;
    protected string $name = '';
    protected ?string $description = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    /**
     * Retrieves all Car entities assigned to this category (1:N).
     *
     * @return Car[]
     * @throws Exception
     */
    public function getCars(): array
    {
        if ($this->id === null) {
            return [];
        }

        /** @var Car[] $cars */
        $cars = $this->getAllRelated(Car::class, 'category_id');
        return $cars;
    }
}
