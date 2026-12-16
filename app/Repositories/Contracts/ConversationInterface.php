<?php

namespace App\Repositories\Contracts;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ConversationInterface
{
    public function findOrCreate(int $campaignId, int $donorId, int $fundraiserId): Conversation;

    public function findOrCreateForItemDonation(int $itemDonationId, int $donorId, int $fundraiserId): Conversation;

    public function findForParticipant(int $id, int $userId): ?Conversation;

    public function listForParticipant(int $userId, bool $isFundraiser, string $filter, int $perPage): LengthAwarePaginator;

    public function paginateMessages(Conversation $conversation, int $perPage): LengthAwarePaginator;

    public function createMessage(Conversation $conversation, array $data): Message;

    public function markUnreadAsRead(Conversation $conversation, int $userId): void;

    public function updateConversation(Conversation $conversation, array $data): Conversation;
}
