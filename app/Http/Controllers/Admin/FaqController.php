<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexFaqRequest;
use App\Http\Requests\StoreFaqRequest;
use App\Http\Requests\UpdateFaqRequest;
use App\Http\Resources\FaqResource;
use App\Services\FaqService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class FaqController extends Controller
{
    public function __construct(private readonly FaqService $faqService) {}

    public function index(IndexFaqRequest $request): JsonResponse
    {
        try {
            $search = $request->validated('search');
            $faqs = $this->faqService->getAll(is_string($search) ? $search : null);

            return ResponseHelper::success(
                FaqResource::collection($faqs),
                trans('faq.list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list admin FAQs.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('faq.list_failed'), 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $faq = $this->faqService->findById($id);

            return ResponseHelper::success(
                new FaqResource($faq),
                trans('faq.detail_success')
            );
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve FAQ detail.', ['faq_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('faq.detail_failed'), 500);
        }
    }

    public function store(StoreFaqRequest $request): JsonResponse
    {
        try {
            $faq = $this->faqService->create($request->validated(), (int) $request->user()->id);

            return ResponseHelper::success(
                new FaqResource($faq),
                trans('faq.created'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to create FAQ.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('faq.create_failed'), 500);
        }
    }

    public function update(UpdateFaqRequest $request, int $id): JsonResponse
    {
        try {
            $faq = $this->faqService->update($id, $request->validated(), (int) $request->user()->id);

            return ResponseHelper::success(
                new FaqResource($faq),
                trans('faq.updated')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to update FAQ.', ['faq_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('faq.update_failed'), 500);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $this->faqService->delete($id, (int) $request->user()->id);

            return ResponseHelper::success(null, trans('faq.deleted'));
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to delete FAQ.', ['faq_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('faq.delete_failed'), 500);
        }
    }
}
