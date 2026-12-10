<?php

namespace App\Repositories\Contracts;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Collection;

interface FaqInterface
{
    /**
     * @return Collection<int, Faq>
     */
    public function getActive(?string $search = null): Collection;

    /**
     * @return Collection<int, Faq>
     */
    public function getAll(?string $search = null): Collection;

    public function findById(int $id): ?Faq;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Faq;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Faq $faq, array $data): Faq;

    public function delete(Faq $faq): bool;
}
