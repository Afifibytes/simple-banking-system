<?php

namespace App\Interfaces\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EloquentRepositoryInterface
{
    /**
     * Find a model by its primary key.
     */
    public function find(int $id): ?Model;

    /**
     * Find a model by its primary key or throw an exception.
     */
    public function findOrFail(int $id): Model;

    /**
     * Get all models.
     */
    public function all(): Collection;

    /**
     * Create a new model.
     */
    public function create(array $data): Model;

    /**
     * Update an existing model.
     */
    public function update(Model $model, array $data): Model;

    /**
     * Delete a model.
     */
    public function delete(Model $model): bool;

    /**
     * Get paginated results.
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator;

    /**
     * Get a fresh instance of the model.
     */
    public function fresh(Model $model): Model;

    /**
     * Count all models.
     */
    public function count(): int;

    /**
     * Find models by a specific column value.
     */
    public function findBy(string $column, $value): Collection;

    /**
     * Find first model by a specific column value.
     */
    public function findFirstBy(string $column, $value): ?Model;

    /**
     * Check if a model exists by a specific column value.
     */
    public function existsBy(string $column, $value): bool;
}
