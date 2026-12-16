<?php

namespace App\Repositories\Eloquents;

use App\Models\Conversation;
use App\Models\Message;
use App\Repositories\Contracts\ConversationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class ConversationEloquent implements ConversationInterface
{
    private const MAX_PER_PAGE = 50;

    public function findOrCreate(int $campaignId, int $donorId, int $fundraiserId): Conversation
    {
        return Conversation::firstOrCreate(
            ['campaign_id' => $campaignId, 'donor_id' => $donorId],
            ['fundraiser_id' => $fundraiserId],
        )->load([
            'campaign:id,title,poster_url',
            'donor:id,name,avatar',
            'fundraiser:id,name,avatar',
            'messages' => fn ($query) => $query->latest()->limit(1)->with('sender:id,name'),
        ]);
    }

    public function findOrCreateForItemDonation(int $itemDonationId, int $donorId, int $fundraiserId): Conversation
    {
        return Conversation::firstOrCreate(
            ['item_donation_id' => $itemDonationId, 'donor_id' => $donorId],
            ['fundraiser_id' => $fundraiserId],
        )->load([
            'itemDonation:id,title,user_id',
            'donor:id,name,avatar',
            'fundraiser:id,name,avatar',
            'messages' => fn ($query) => $query->latest()->limit(1)->with('sender:id,name'),
        ]);
    }

    public function findForParticipant(int $id, int $userId): ?Conversation
    {
        return Conversation::with(['campaign:id,title,poster_url', 'itemDonation:id,title,user_id', 'donor:id,name,avatar', 'fundraiser:id,name,avatar'])
            ->whereKey($id)
            ->where(fn ($query) => $query->where('donor_id', $userId)->orWhere('fundraiser_id', $userId))
            ->first();
    }

    public function listForParticipant(int $userId, bool $isFundraiser, string $filter, int $perPage): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return Conversation::with([
            'campaign:id,title,poster_url',
            'itemDonation:id,title,user_id',
            'donor:id,name,avatar',
            'fundraiser:id,name,avatar',
            'messages' => fn ($query) => $query->latest()->limit(1)->with('sender:id,name'),
        ])
            ->withCount(['messages as unread_count' => fn ($query) => $query->whereNull('read_at')->where('sender_id', '!=', $userId)])
            ->where(fn ($query) => $query->where('donor_id', $userId)
                ->when($isFundraiser, fn ($side) => $side->orWhere('fundraiser_id', $userId)))
            ->where(fn ($query) => $query
                ->where(fn ($side) => $side->where('donor_id', $userId)->whereNull('donor_archived_at'))
                ->when($isFundraiser, fn ($side) => $side->orWhere(fn ($fundraiserSide) => $fundraiserSide->where('fundraiser_id', $userId)->whereNull('fundraiser_archived_at'))))
            ->when($filter === 'unread', fn ($query) => $query->whereHas('messages', fn ($messages) => $messages->whereNull('read_at')->where('sender_id', '!=', $userId)))
            ->when($filter === 'favorite', fn ($query) => $query->where(fn ($side) => $side
                ->where(fn ($donor) => $donor->where('donor_id', $userId)->whereNotNull('donor_favorite_at'))
                ->when($isFundraiser, fn ($side) => $side->orWhere(fn ($fundraiser) => $fundraiser->where('fundraiser_id', $userId)->whereNotNull('fundraiser_favorite_at')))))
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function paginateMessages(Conversation $conversation, int $perPage): LengthAwarePaginator
    {
        return $conversation->messages()->with('sender:id,name,avatar')->oldest()->paginate(max(1, min($perPage, self::MAX_PER_PAGE)));
    }

    public function createMessage(Conversation $conversation, array $data): Message
    {
        $message = $conversation->messages()->create($data)->load('sender:id,name,avatar');
        $conversation->update(['last_message_at' => $message->created_at]);

        return $message;
    }

    public function markUnreadAsRead(Conversation $conversation, int $userId): void
    {
        $conversation->messages()
            ->where('sender_id', '!=', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => Carbon::now()]);
    }

    public function updateConversation(Conversation $conversation, array $data): Conversation
    {
        $conversation->update($data);

        return $conversation->refresh();
    }
}
