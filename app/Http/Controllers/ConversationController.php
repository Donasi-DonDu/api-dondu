<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexConversationMessageRequest;
use App\Http\Requests\IndexConversationRequest;
use App\Http\Requests\StoreConversationMessageRequest;
use App\Http\Requests\UpdateConversationFavoriteRequest;
use App\Http\Resources\ConversationCollection;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageCollection;
use App\Http\Resources\MessageResource;
use App\Services\ConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ConversationController extends Controller
{
    public function __construct(private readonly ConversationService $conversationService) {}

    public function index(IndexConversationRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $conversations = $this->conversationService->list(
                $request->user(),
                $data['filter'] ?? 'all',
                (int) ($data['per_page'] ?? 15),
            );

            return ResponseHelper::success(new ConversationCollection($conversations), trans('chat.list_success'));
        } catch (HttpExceptionInterface $exception) {
            return ResponseHelper::error(null, $exception->getMessage(), $exception->getStatusCode());
        } catch (Throwable $throwable) {
            Log::error('Failed to list conversations.', ['exception' => $throwable]);

            return ResponseHelper::error(null, trans('chat.list_failed'), 500);
        }
    }

    public function start(Request $request, int $campaignId): JsonResponse
    {
        try {
            $conversation = $this->conversationService->start($campaignId, $request->user());

            return ResponseHelper::success(new ConversationResource($conversation), trans('chat.opened'), 201);
        } catch (HttpExceptionInterface $exception) {
            return ResponseHelper::error(null, $exception->getMessage(), $exception->getStatusCode());
        } catch (Throwable $throwable) {
            Log::error('Failed to open conversation.', ['campaign_id' => $campaignId, 'exception' => $throwable]);

            return ResponseHelper::error(null, trans('chat.open_failed'), 500);
        }
    }

    public function startFromItemDonation(Request $request, int $itemDonationId): JsonResponse
    {
        try {
            $conversation = $this->conversationService->startFromItemDonation($itemDonationId, $request->user());

            return ResponseHelper::success(new ConversationResource($conversation), trans('chat.opened'), 201);
        } catch (HttpExceptionInterface $exception) {
            return ResponseHelper::error(null, $exception->getMessage(), $exception->getStatusCode());
        } catch (Throwable $throwable) {
            Log::error('Failed to open item donation conversation.', ['item_donation_id' => $itemDonationId, 'exception' => $throwable]);

            return ResponseHelper::error(null, trans('chat.open_failed'), 500);
        }
    }

    public function messages(IndexConversationMessageRequest $request, int $id): JsonResponse
    {
        try {
            $messages = $this->conversationService->messages(
                $id,
                $request->user(),
                (int) ($request->validated()['per_page'] ?? 30),
            );

            return ResponseHelper::success(new MessageCollection($messages), trans('chat.messages_success'));
        } catch (HttpExceptionInterface $exception) {
            return ResponseHelper::error(null, $exception->getMessage(), $exception->getStatusCode());
        } catch (Throwable $throwable) {
            Log::error('Failed to list conversation messages.', ['conversation_id' => $id, 'exception' => $throwable]);

            return ResponseHelper::error(null, trans('chat.messages_failed'), 500);
        }
    }

    public function storeMessage(StoreConversationMessageRequest $request, int $id): JsonResponse
    {
        try {
            $result = $this->conversationService->send($id, $request->user(), $request->validated());

            return ResponseHelper::success(new MessageResource($result['message']), trans('chat.message_sent'), 201);
        } catch (HttpExceptionInterface $exception) {
            return ResponseHelper::error(null, $exception->getMessage(), $exception->getStatusCode());
        } catch (Throwable $throwable) {
            Log::error('Failed to send conversation message.', ['conversation_id' => $id, 'exception' => $throwable]);

            return ResponseHelper::error(null, trans('chat.message_send_failed'), 500);
        }
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        try {
            $this->conversationService->markRead($id, $request->user());

            return ResponseHelper::success(null, trans('chat.marked_read'));
        } catch (HttpExceptionInterface $exception) {
            return ResponseHelper::error(null, $exception->getMessage(), $exception->getStatusCode());
        } catch (Throwable $throwable) {
            Log::error('Failed to mark conversation as read.', ['conversation_id' => $id, 'exception' => $throwable]);

            return ResponseHelper::error(null, trans('chat.mark_read_failed'), 500);
        }
    }

    public function favorite(UpdateConversationFavoriteRequest $request, int $id): JsonResponse
    {
        try {
            $this->conversationService->setFavorite($id, $request->user(), $request->boolean('favorite'));

            return ResponseHelper::success(null, trans('chat.favorite_updated'));
        } catch (HttpExceptionInterface $exception) {
            return ResponseHelper::error(null, $exception->getMessage(), $exception->getStatusCode());
        } catch (Throwable $throwable) {
            Log::error('Failed to update conversation favorite.', ['conversation_id' => $id, 'exception' => $throwable]);

            return ResponseHelper::error(null, trans('chat.favorite_update_failed'), 500);
        }
    }

    public function archive(Request $request, int $id): JsonResponse
    {
        try {
            $this->conversationService->archive($id, $request->user());

            return ResponseHelper::success(null, trans('chat.archived'));
        } catch (HttpExceptionInterface $exception) {
            return ResponseHelper::error(null, $exception->getMessage(), $exception->getStatusCode());
        } catch (Throwable $throwable) {
            Log::error('Failed to archive conversation.', ['conversation_id' => $id, 'exception' => $throwable]);

            return ResponseHelper::error(null, trans('chat.archive_failed'), 500);
        }
    }
}
