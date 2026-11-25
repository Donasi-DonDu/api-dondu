<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Repositories\Contracts\CatalogCommentInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class CatalogCommentService
{
    public function __construct(
        private readonly CatalogCommentInterface $catalogCommentRepository,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        return $this->catalogCommentRepository->getAll($perPage);
    }

    public function create(int $userId, string $commentText): object
    {
        return $this->transactionManager->run(
            fn (): object => $this->catalogCommentRepository->create([
                'user_id' => $userId,
                'comment_text' => $commentText,
            ])
        );
    }

    public function update(int $id, int $userId, string $commentText): object
    {
        return $this->transactionManager->run(function () use ($id, $userId, $commentText): object {
            $comment = $this->findComment($id);
            $this->ensureOwner($comment, $userId);

            return $this->catalogCommentRepository->update($comment, [
                'comment_text' => $commentText,
            ]);
        });
    }

    public function delete(int $id, int $userId): void
    {
        $this->transactionManager->run(function () use ($id, $userId): void {
            $comment = $this->findComment($id);
            $this->ensureOwner($comment, $userId);

            $this->catalogCommentRepository->delete($comment);
        });
    }

    private function findComment(int $id): object
    {
        $comment = $this->catalogCommentRepository->findById($id);

        if (! $comment) {
            throw ValidationException::withMessages([
                'comment' => trans('catalog_comment.not_found'),
            ]);
        }

        return $comment;
    }

    private function ensureOwner(object $comment, int $userId): void
    {
        if ($comment->user_id !== $userId) {
            throw new AuthorizationException(trans('catalog_comment.unauthorized'));
        }
    }
}
