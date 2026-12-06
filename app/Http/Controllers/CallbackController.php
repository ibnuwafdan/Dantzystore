<?php

namespace App\Http\Controllers;

use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CallbackController extends Controller
{
    public function payment(Request $request, TransactionService $transactionService): JsonResponse
    {
        $signature = $request->header('X-Callback-Signature') ?? $request->input('signature');
        $payload = $request->all();

        $result = $transactionService->handlePaymentCallback(
            $payload,
            is_string($signature) ? $signature : null,
            $request->ip()
        );

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['http_status']);
    }
}
