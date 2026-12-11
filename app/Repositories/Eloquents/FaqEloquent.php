<?php

namespace App\Repositories\Eloquents;

use App\Models\Faq;
use App\Repositories\Contracts\FaqInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class FaqEloquent implements FaqInterface
{
    public function getActive(?string $search = null): Collection
    {
        $normalizedSearch = $search !== null ? strtolower(trim($search)) : '';

        return Faq::query()
            ->where('is_active', true)
            ->when($normalizedSearch !== '', function (Builder $query) use ($normalizedSearch): void {
                $pattern = "%{$normalizedSearch}%";
                $query->where(function (Builder $sub) use ($pattern): void {
                    $sub->whereRaw('LOWER(question) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(answer) LIKE ?', [$pattern]);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function getAll(?string $search = null): Collection
    {
        return Faq::query()
            ->when($search !== null && $search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->where('question', 'like', "%{$search}%")
                        ->orWhere('answer', 'like', "%{$search}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function findById(int $id): ?Faq
    {
        return Faq::query()->find($id);
    }

    public function create(array $data): Faq
    {
        return Faq::query()->create($data);
    }

    public function update(Faq $faq, array $data): Faq
    {
        $faq->update($data);

        return $faq->refresh();
    }

    public function delete(Faq $faq): bool
    {
        return (bool) $faq->delete();
    }
}
