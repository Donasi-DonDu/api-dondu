<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FaqTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_can_list_active_faqs_ordered_and_filtered_by_search(): void
    {
        $second = Faq::factory()->create([
            'question' => 'Bagaimana cara melakukan donasi barang?',
            'answer' => 'Pilih campaign donasi barang lalu antar ke posko.',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $first = Faq::factory()->create([
            'question' => 'Apa saja bentuk donasi yang bisa diberikan di Dondu?',
            'answer' => 'Uang dan barang.',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $inactive = Faq::factory()->inactive()->create([
            'question' => 'FAQ tersembunyi untuk draft?',
            'sort_order' => 0,
        ]);

        $response = $this->getJson('/api/faqs?search=donasi')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $ids = collect($response->json('data'))->pluck('id')->all();

        $this->assertContains($first->id, $ids);
        $this->assertContains($second->id, $ids);
        $this->assertNotContains($inactive->id, $ids);
        $this->assertLessThan(array_search($second->id, $ids, true), array_search($first->id, $ids, true));
    }

    public function test_non_admin_cannot_manage_faqs(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/admin/faqs', [
            'question' => 'Pertanyaan uji?',
            'answer' => 'Jawaban uji.',
        ])->assertStatus(403);
    }

    public function test_admin_can_crud_faqs(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $created = $this->postJson('/api/admin/faqs', [
            'question' => 'Pembayaran saya gagal, apa yang harus dilakukan?',
            'answer' => 'Cek kembali status transaksi di menu riwayat donasi.',
            'sort_order' => 5,
            'is_active' => true,
        ])->assertStatus(201)
            ->assertJsonPath('data.question', 'Pembayaran saya gagal, apa yang harus dilakukan?')
            ->assertJsonPath('data.sort_order', 5);

        $faqId = (int) $created->json('data.id');

        $this->getJson('/api/admin/faqs')
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $faqId]);

        $this->getJson("/api/admin/faqs/{$faqId}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $faqId);

        $this->putJson("/api/admin/faqs/{$faqId}", [
            'answer' => 'Jawaban terbaru untuk pembayaran gagal.',
            'is_active' => false,
        ])->assertStatus(200)
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson("/api/admin/faqs/{$faqId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('faqs', ['id' => $faqId]);
    }
}
