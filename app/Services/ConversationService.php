<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\ConversationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ConversationService
{
    public function __construct(
        private readonly ConversationInterface $conversationRepo,
        private readonly CampaignInterface $campaignRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function list(User $user, string $filter, int $perPage): LengthAwarePaginator
    {
        return $this->conversationRepo->listForParticipant($user->id, $user->isFundraiser(), $filter, $perPage);
    }

    public function start(int $campaignId, User $user): Conversation
    {
        $campaign = $this->campaignRepo->findPublicById($campaignId);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        if ($campaign->user_id === $user->id) {
            throw new AccessDeniedHttpException(trans('chat.cannot_chat_self'));
        }

        if (! $campaign->user?->isFundraiser()) {
            throw new AccessDeniedHttpException(trans('auth.forbidden_fundraiser'));
        }

        return $this->conversationRepo->findOrCreate($campaign->id, $user->id, $campaign->user_id);
    }

    public function messages(int $conversationId, User $user, int $perPage): LengthAwarePaginator
    {
        $conversation = $this->getParticipantConversation($conversationId, $user);
        $this->conversationRepo->markUnreadAsRead($conversation, $user->id);

        return $this->conversationRepo->paginateMessages($conversation, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{message: Message}
     */
    public function send(int $conversationId, User $user, array $data): array
    {
        $conversation = $this->getParticipantConversation($conversationId, $user);
        $content = $data['content'];

        return $this->transactionManager->run(function () use ($conversation, $user, $content): array {
            $message = $this->conversationRepo->createMessage($conversation, [
                'sender_id' => $user->id,
                'content' => $content,
            ]);
            $this->conversationRepo->updateConversation($conversation, [
                'donor_archived_at' => null,
                'fundraiser_archived_at' => null,
            ]);

            return ['message' => $message];
        });
    }

    public function markRead(int $conversationId, User $user): void
    {
        $this->conversationRepo->markUnreadAsRead($this->getParticipantConversation($conversationId, $user), $user->id);
    }

    public function setFavorite(int $conversationId, User $user, bool $favorite): void
    {
        $conversation = $this->getParticipantConversation($conversationId, $user);
        $field = $conversation->donor_id === $user->id ? 'donor_favorite_at' : 'fundraiser_favorite_at';

        $this->conversationRepo->updateConversation($conversation, [$field => $favorite ? Carbon::now() : null]);
    }

    public function archive(int $conversationId, User $user): void
    {
        $conversation = $this->getParticipantConversation($conversationId, $user);
        $field = $conversation->donor_id === $user->id ? 'donor_archived_at' : 'fundraiser_archived_at';

        $this->conversationRepo->updateConversation($conversation, [$field => Carbon::now()]);
    }

    private function getParticipantConversation(int $conversationId, User $user): Conversation
    {
        $conversation = $this->conversationRepo->findForParticipant($conversationId, $user->id);

        if (! $conversation) {
            throw new NotFoundHttpException(trans('chat.not_found'));
        }

        if ($conversation->fundraiser_id === $user->id && ! $user->isFundraiser()) {
            throw new AccessDeniedHttpException(trans('auth.forbidden_fundraiser'));
        }

        return $conversation;
    }
}
