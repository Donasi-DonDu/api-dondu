<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Contracts\TransactionManagerInterface;
use App\Models\Faq;
use App\Repositories\Contracts\FaqInterface;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FaqService
{
    public const PUBLIC_CACHE_NAMESPACE = 'faqs_public';

    private const CACHE_TTL_SECONDS = 3600;

    public function __construct(
        private readonly FaqInterface $faqRepository,
        private readonly AuditLogService $auditLogService,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    /**
     * @return Collection<int, Faq>
     */
    public function getPublic(?string $search = null): Collection
    {
        $normalizedSearch = $search !== null ? strtolower(trim($search)) : '';
        $keySuffix = 'search:'.md5($normalizedSearch);

        return $this->cacheManager->rememberVersioned(
            self::PUBLIC_CACHE_NAMESPACE,
            $keySuffix,
            self::CACHE_TTL_SECONDS,
            fn (): Collection => $this->faqRepository->getActive($normalizedSearch !== '' ? $normalizedSearch : null)
        );
    }

    /**
     * @return Collection<int, Faq>
     */
    public function getAll(?string $search = null): Collection
    {
        return $this->faqRepository->getAll($search);
    }

    public function findById(int $id): Faq
    {
        $faq = $this->faqRepository->findById($id);

        if (! $faq) {
            throw new NotFoundHttpException(trans('faq.not_found'));
        }

        return $faq;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $adminId): Faq
    {
        $faq = $this->transactionManager->run(function () use ($data, $adminId): Faq {
            $faq = $this->faqRepository->create([
                'question' => $data['question'],
                'answer' => $data['answer'],
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->auditLogService->record(
                $adminId,
                'create_faq',
                Faq::class,
                $faq->id,
                null,
                [
                    'question' => $faq->question,
                    'sort_order' => $faq->sort_order,
                    'is_active' => $faq->is_active,
                ]
            );

            return $faq;
        });

        $this->cacheManager->invalidateNamespace(self::PUBLIC_CACHE_NAMESPACE);

        return $faq;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data, int $adminId): Faq
    {
        $updated = $this->transactionManager->run(function () use ($id, $data, $adminId): Faq {
            $faq = $this->findById($id);
            $oldValues = [
                'question' => $faq->question,
                'answer' => $faq->answer,
                'sort_order' => $faq->sort_order,
                'is_active' => $faq->is_active,
            ];

            $updated = $this->faqRepository->update($faq, $data);

            $this->auditLogService->record(
                $adminId,
                'update_faq',
                Faq::class,
                $updated->id,
                $oldValues,
                [
                    'question' => $updated->question,
                    'answer' => $updated->answer,
                    'sort_order' => $updated->sort_order,
                    'is_active' => $updated->is_active,
                ]
            );

            return $updated;
        });

        $this->cacheManager->invalidateNamespace(self::PUBLIC_CACHE_NAMESPACE);

        return $updated;
    }

    public function delete(int $id, int $adminId): void
    {
        $this->transactionManager->run(function () use ($id, $adminId): void {
            $faq = $this->findById($id);
            $oldValues = [
                'question' => $faq->question,
                'sort_order' => $faq->sort_order,
                'is_active' => $faq->is_active,
            ];

            $this->faqRepository->delete($faq);

            $this->auditLogService->record(
                $adminId,
                'delete_faq',
                Faq::class,
                $id,
                $oldValues,
                null
            );
        });

        $this->cacheManager->invalidateNamespace(self::PUBLIC_CACHE_NAMESPACE);
    }
}
