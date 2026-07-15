<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class BaseService
{
    /**
     * Child services must set: protected string $model = Category::class;
     */
    /**
     * @var class-string<Model>
     */
    protected string $model;

    public function __construct()
    {
        if (empty($this->model)) {
            throw new \LogicException(static::class . ' must define a $model property.');
        }
    }

    protected function query(): Builder
    {
        return $this->model::query();
    }

    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->query();

        if (method_exists($this->model, 'scopeFilter')) {
            $query->filter($filters);
        }

        if (empty($filters['sort_by'])) {
            $query->orderBy('id'); // deterministic pagination — never paginate unordered
        }

        return $query->paginate($perPage);
    }

    public function find(int|string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    public function create(array $data): Model
    {
        return $this->model::create($data);
    }

    public function update(Model $model, array $data): Model
    {
        $model->update($data);
        return $model->refresh();
    }

    public function delete(Model $model): bool
    {
        return $model->delete();
    }
}
