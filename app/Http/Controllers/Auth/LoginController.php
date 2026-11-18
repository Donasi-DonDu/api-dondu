<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\LoginMessage;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\LoginResource;
use App\Services\LoginService;
use Illuminate\Http\JsonResponse;

class LoginController extends Controller
{
    public function __construct(private readonly LoginService $loginService) {}

    public function __invoke(LoginRequest $request): JsonResponse
    {
        $result = $this->loginService->login($request->validated());

        return response()->json([
            'message' => LoginMessage::SUCCESS,
            'data' => new LoginResource($result['user'], $result['token']),
        ]);
    }
}
