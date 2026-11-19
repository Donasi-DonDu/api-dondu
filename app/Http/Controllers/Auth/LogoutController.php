<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\LogoutMessage;
use App\Http\Controllers\Controller;
use App\Http\Resources\LogoutResource;
use App\Services\LogoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    public function __construct(private readonly LogoutService $logoutService) {}

    public function __invoke(Request $request): JsonResponse
    {
        $this->logoutService->logout($request->user());

        return response()->json([
            'message' => LogoutMessage::SUCCESS,
            'data' => new LogoutResource(null),
        ]);
    }
}
