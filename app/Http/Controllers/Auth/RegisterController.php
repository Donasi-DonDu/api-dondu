<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\RegisterMessage;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\RegisterResource;
use App\Services\RegisterService;
use Illuminate\Http\JsonResponse;

class RegisterController extends Controller
{
    public function __construct(private readonly RegisterService $registerService) {}

    public function __invoke(RegisterRequest $request): JsonResponse
    {
        $user = $this->registerService->register($request->validated());

        return response()->json([
            'message' => RegisterMessage::SUCCESS,
            'data' => new RegisterResource($user),
        ], 201);
    }
}
