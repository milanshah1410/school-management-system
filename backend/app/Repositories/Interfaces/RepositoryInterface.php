<?php

namespace App\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface RepositoryInterface
{
    public function all(array $filters = [], array $with = []): \Illuminate\Database\Eloquent\Collection;
    public function paginate(int $perPage = 20, array $filters = [], array $with = []): LengthAwarePaginator;
    public function findById(int $id, array $with = []): ?Model;
    public function create(array $data): Model;
    public function update(Model $model, array $data): Model;
    public function delete(Model $model): bool;
}
