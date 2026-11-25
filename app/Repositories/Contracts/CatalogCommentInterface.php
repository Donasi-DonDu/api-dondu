<?php

namespace App\Repositories\Contracts;

use App\Models\CatalogComment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CatalogCommentInterface
{
    public function create(array $data): CatalogComment;

    public function getAll(int $perPage = 15): LengthAwarePaginator;

    public function findById(int $id): ?CatalogComment;

    public function update(CatalogComment $comment, array $data): CatalogComment;

    public function delete(CatalogComment $comment): bool;
}
