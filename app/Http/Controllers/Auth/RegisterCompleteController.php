<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterCompleteRequest;
use App\Http\Resources\RegisterResource;
use App\Services\RegisterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class RegisterCompleteController extends Controller
{
    public function __construct(private readonly RegisterService $registerService) {}

    public function __invoke(RegisterCompleteRequest $request): JsonResponse
    {
        return $this->complete($request);
    }

    public function complete(RegisterCompleteRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $result = $this->registerService->step3Complete($data);

            return ResponseHelper::success(
                new RegisterResource($result['user']),
                trans('auth.register_success'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            return ResponseHelper::error(null, trans('auth.register_failed').'. '.$th->getMessage());
        }
    }
}
