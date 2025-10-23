<?php

namespace App\Repositories;

use App\Interfaces\Repositories\EloquentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

abstract class EloquentRepository implements EloquentRepositoryInterface
{
    /**
     * The Eloquent model instance.
     */
    protected Model $model;

    /**
     * EloquentRepository constructor.
     */
    public function __construct()
    {
        $this->model = app($this->model());
    }

    /**
     * Get the model class name.
     */
    abstract protected function model(): string;

    /**
     * Find a model by its primary key.
     */
    public function find(int $id): ?Model
    {
        return $this->model->find($id);
    }

    /**
     * Find a model by its primary key or throw an exception.
     */
    public function findOrFail(int $id): Model
    {
        return $this->model->findOrFail($id);
    }

    /**
     * Get all models.
     */
    public function all(): Collection
    {
        return $this->model->all();
    }

    /**
     * Create a new model.
     */
    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    /**
     * Update an existing model.
     */
    public function update(Model $model, array $data): Model
    {
        $model->update($data);
        return $model->fresh();
    }

    /**
     * Delete a model.
     */
    public function delete(Model $model): bool
    {
        return $model->delete();
    }

    /**
     * Get paginated results.
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->paginate($perPage);
    }

    /**
     * Get a fresh instance of the model.
     */
    public function fresh(Model $model): Model
    {
        return $model->fresh();
    }

    /**
     * Count all models.
     */
    public function count(): int
    {
        return $this->model->count();
    }

    /**
     * Find models by a specific column value.
     */
    public function findBy(string $column, $value): Collection
    {
        return $this->model->where($column, $value)->get();
    }

    /**
     * Find first model by a specific column value.
     */
    public function findFirstBy(string $column, $value): ?Model
    {
        return $this->model->where($column, $value)->first();
    }

    /**
     * Check if a model exists by a specific column value.
     */
    public function existsBy(string $column, $value): bool
    {
        return $this->model->where($column, $value)->exists();
    }
}
