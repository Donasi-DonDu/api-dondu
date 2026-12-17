<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FaqTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_public_can_list_and_search_only_active_faqs(): void
    {
        $suffix = fake()->unique()->lexify('????????');

        $secondFaq = Faq::create([
            'question' => 'Pertanyaan Kedua '.$suffix,
            'answer' => 'Jawaban kedua untuk pencarian '.$suffix,
            'sort_order' => 20,
            'is_active' => true,
        ]);

        $firstFaq = Faq::create([
            'question' => 'Pertanyaan Pertama '.$suffix,
            'answer' => 'Jawaban pertama '.$suffix,
            'sort_order' => 10,
            'is_active' => true,
        ]);

        Faq::create([
            'question' => 'Pertanyaan Nonaktif '.$suffix,
            'answer' => 'Tidak boleh tampil publik '.$suffix,
            'sort_order' => 1,
            'is_active' => false,
        ]);

        $response = $this->getJson("/api/faqs?search={$suffix}");

        $response->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $firstFaq->id)
            ->assertJsonPath('data.1.id', $secondFaq->id);
    }

    public function test_non_admin_cannot_access_admin_faq_endpoints(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/admin/faqs')->assertStatus(403);
        $this->postJson('/api/admin/faqs', [
            'question' => 'Pertanyaan terlarang?',
            'answer' => 'Tidak boleh dibuat oleh user biasa.',
        ])->assertStatus(403);
    }

    public function test_admin_can_crud_faqs_and_invalidate_public_cache(): void
    {
        $admin = User::factory()->admin()->create();
        $suffix = fake()->unique()->lexify('????????');

        // Warm public FAQ cache first
        $this->getJson('/api/faqs')->assertStatus(200);

        Sanctum::actingAs($admin);

        // Validation error on empty payload
        $this->postJson('/api/admin/faqs', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['question', 'answer'], 'meta.errors');

        // Create FAQ
        $createResponse = $this->postJson('/api/admin/faqs', [
            'question' => 'Cara donasi barang '.$suffix.'?',
            'answer' => 'Pilih barang di katalog lalu hubungi pendonasi.',
            'sort_order' => 5,
            'is_active' => true,
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.question', 'Cara donasi barang '.$suffix.'?')
            ->assertJsonPath('data.is_active', true);

        $faqId = (int) $createResponse->json('data.id');

        // Public cache is invalidated so new FAQ appears immediately
        $publicList = $this->getJson('/api/faqs')->assertStatus(200);
        $this->assertContains($faqId, collect($publicList->json('data'))->pluck('id')->all());

        // Detail & Update FAQ (set inactive)
        $this->getJson("/api/admin/faqs/{$faqId}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $faqId);

        $this->putJson("/api/admin/faqs/{$faqId}", [
            'question' => 'Cara donasi diperbarui '.$suffix.'?',
            'is_active' => false,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.question', 'Cara donasi diperbarui '.$suffix.'?')
            ->assertJsonPath('data.is_active', false);

        // Hidden from public after deactivation, still visible in admin list
        $publicAfterUpdate = $this->getJson('/api/faqs')->assertStatus(200);
        $this->assertNotContains($faqId, collect($publicAfterUpdate->json('data'))->pluck('id')->all());

        $adminList = $this->getJson("/api/admin/faqs?search={$suffix}")->assertStatus(200);
        $this->assertContains($faqId, collect($adminList->json('data'))->pluck('id')->all());

        // Delete FAQ
        $this->deleteJson("/api/admin/faqs/{$faqId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('faqs', ['id' => $faqId]);
    }
}
