<?php

namespace App\Repositories\Eloquents;

use App\Models\CatalogComment;
use App\Repositories\Contracts\CatalogCommentInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CatalogCommentEloquent implements CatalogCommentInterface
{
    public function create(array $data): CatalogComment
    {
        return CatalogComment::create($data)->load('user');
    }

    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        return CatalogComment::with('user')->latest()->paginate($perPage);
    }

    public function findById(int $id): ?CatalogComment
    {
        return CatalogComment::with('user')->find($id);
    }

    public function update(CatalogComment $comment, array $data): CatalogComment
    {
        $comment->update($data);

        return $comment->refresh()->load('user');
    }

    public function delete(CatalogComment $comment): bool
    {
        return $comment->delete();
    }
}
