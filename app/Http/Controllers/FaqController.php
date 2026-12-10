<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexFaqRequest;
use App\Http\Resources\FaqResource;
use App\Services\FaqService;
use Illuminate\Http\JsonResponse;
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
            $faqs = $this->faqService->getPublic(is_string($search) ? $search : null);

            return ResponseHelper::success(
                FaqResource::collection($faqs),
                trans('faq.list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list public FAQs.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('faq.list_failed'), 500);
        }
    }
}
