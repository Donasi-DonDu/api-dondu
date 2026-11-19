<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\RegisterResource;
use App\Services\RegisterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class RegisterController extends Controller
{
    public function __construct(private readonly RegisterService $registerService) {}

    public function __invoke(RegisterRequest $request): JsonResponse
    {
        return $this->register($request);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $result = DB::transaction(fn () => $this->registerService->register($data));

            $message = is_array($result) && isset($result['message'])
                ? $result['message']
                : trans('auth.register_success');

            return ResponseHelper::success(new RegisterResource($result), $message, 201);
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (Throwable $th) {
            return ResponseHelper::error(null, trans('auth.register_failed').'. '.$th->getMessage());
        }
    }
}
