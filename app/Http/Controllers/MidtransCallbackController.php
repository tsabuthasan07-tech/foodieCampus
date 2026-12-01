<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransCallbackController extends Controller
{
    public function handle(Request $request, MidtransService $midtrans): JsonResponse
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = (string) $request->input('fraud_status', '');
        $paymentType = $request->input('payment_type') ? (string) $request->input('payment_type') : null;

        $serverKey = (string) config('midtrans.server_key', '');
        if ($serverKey === '') {
            Log::error('Midtrans callback diterima tetapi MIDTRANS_SERVER_KEY kosong.');

            return response()->json(['message' => 'Midtrans server key not configured'], 500);
        }

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
        if (! hash_equals($expectedSignature, $signatureKey)) {
            Log::warning('Midtrans callback signature tidak valid.', [
                'order_id' => $orderId,
            ]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        if (str_starts_with($orderId, 'CODFEE-')) {
            $res = $midtrans->settleCodFeePaymentFromMidtrans($orderId, $transactionStatus, $fraudStatus);
            if ($res['status'] === 'not_found') {
                return response()->json(['message' => 'COD fee payment not found'], 404);
            }

            return response()->json([
                'message' => 'COD fee callback processed',
                'midtrans_order_id' => $orderId,
                'paid' => $res['paid'],
            ]);
        }

        if (str_starts_with($orderId, 'PROMO-')) {
            $res = $midtrans->settlePromotionBatchFromMidtrans($orderId, $transactionStatus, $fraudStatus, $paymentType);
            if ($res['status'] === 'not_found') {
                return response()->json(['message' => 'Promotion not found'], 404);
            }

            return response()->json([
                'message' => 'Promotion callback processed',
                'midtrans_order_id' => $orderId,
                'paid' => $res['paid'],
                'count' => $res['count'],
            ]);
        }

        $order = Order::where('order_code', $orderId)->first();
        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $res = $midtrans->settleOrderFromMidtrans($order, $transactionStatus, $fraudStatus, $paymentType);

        return response()->json([
            'message' => 'Callback processed',
            'order_code' => $order->order_code,
            'paid' => $res['paid'],
            'payment_status' => $res['status'],
        ]);
    }
}
