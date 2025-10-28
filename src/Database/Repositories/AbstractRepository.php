<?php

namespace CompanyName\Microservices\Database\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

abstract class AbstractRepository
{
    protected Model $model;

    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    public function find(int $id): ?Model
    {
        return $this->model->find($id);
    }

    public function findByUuid(string $uuid): ?Model
    {
        return $this->model->where('id', $uuid)->first();
    }

    public function all(): Collection
    {
        return $this->model->all();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->paginate($perPage);
    }

    public function create(array $attributes): Model
    {
        return $this->model->create($attributes);
    }

    public function update(Model $model, array $attributes): Model
    {
        $model->update($attributes);
        return $model->fresh();
    }

    public function delete(Model $model): bool
    {
        return $model->delete();
    }

    public function findBy(string $field, mixed $value): ?Model
    {
        return $this->model->where($field, $value)->first();
    }

    public function findManyBy(string $field, mixed $value): Collection
    {
        return $this->model->where($field, $value)->get();
    }

    public function exists(string $field, mixed $value): bool
    {
        return $this->model->where($field, $value)->exists();
    }

    public function count(): int
    {
        return $this->model->count();
    }

    public function countBy(string $field, mixed $value): int
    {
        return $this->model->where($field, $value)->count();
    }

    public function getModel(): Model
    {
        return $this->model;
    }
}
