<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MidtransController extends Controller
{
    public function checkout(Request $request, string $id)
    {
        $key = config('services.midtrans.key');
        abort_unless($key, 503, 'Midtrans belum dikonfigurasi.');
        $environment = config('services.midtrans.production') ? '' : '.sandbox';

        return DB::transaction(function () use ($id, $request, $key, $environment) {
            $order = Order::lockForUpdate()->findOrFail($id);
            abort_unless($order->client_id == $request->user()->id, 403);
            abort_unless($order->payment_method === 'Midtrans' && $order->payment_status === 'PENDING', 409);
            $http = Http::withBasicAuth($key, '')->acceptJson()->timeout(12);
            if ($order->checkout_url) {
                if (now()->lt($order->checkout_expires_at)) {
                    return ['url' => $order->checkout_url];
                }
                $status = $http->get("https://api{$environment}.midtrans.com/v2/{$order->gateway_reference}/status");
                if ((string) $status->json('status_code') !== '404') {
                    $status->throw();
                    abort_unless(in_array($status->json('transaction_status'), ['expire', 'cancel', 'deny'], true),
                        409, 'Pembayaran sebelumnya masih diproses. Periksa status transaksi di Midtrans.');
                }
            }

            $reference = 'NX-' . Str::ulid();
            $response = $http->post("https://app{$environment}.midtrans.com/snap/v1/transactions", [
                'transaction_details' => ['order_id' => $reference, 'gross_amount' => (int) $order->total],
                'customer_details' => ['first_name' => $order->customer_name, 'email' => $order->customer_email],
                'expiry' => ['unit' => 'hours', 'duration' => 24],
                'callbacks' => ['finish' => rtrim(config('app.url'), '/') . '/#customer-dashboard'],
            ]);
            $url = $response->json('redirect_url');
            abort_unless($response->successful() && is_string($url)
                && str_starts_with($url, "https://app{$environment}.midtrans.com/"), 502, 'Midtrans belum dapat membuka pembayaran.');
            $order->gateway_reference = $reference;
            $order->checkout_url = $url;
            $order->checkout_expires_at = now()->addHours(24)->addMinutes(5);
            $order->save();

            return ['url' => $url];
        });
    }

    public function notification(Request $request)
    {
        $data = $request->validate([
            'order_id' => 'required|string|max:64', 'status_code' => 'required|string',
            'gross_amount' => 'required|string|regex:/^\d{1,13}\.00$/', 'signature_key' => 'required|string',
        ]);
        $serverKey = config('services.midtrans.key');
        $signatureSecret = config('services.midtrans.signature_secret_key');
        abort_unless($serverKey && $signatureSecret, 503, 'Kunci Midtrans belum dikonfigurasi.');

        $expectedSignature = hash('sha512', $data['order_id'] . $data['status_code'] . $data['gross_amount'] . $signatureSecret);
        abort_unless(hash_equals($expectedSignature, $data['signature_key']), 403);
        $order = Order::where('gateway_reference', $data['order_id'])->firstOrFail();
        $host = config('services.midtrans.production') ? 'api.midtrans.com' : 'api.sandbox.midtrans.com';
        $status = Http::withBasicAuth($serverKey, '')->timeout(12)
            ->get("https://{$host}/v2/{$order->gateway_reference}/status")->throw()->json();
        abort_unless(($status['order_id'] ?? '') === $data['order_id']
            && ($status['gross_amount'] ?? '') === number_format($order->total, 2, '.', ''), 409);
        $paid = ($status['transaction_status'] ?? '') === 'settlement'
            || (($status['transaction_status'] ?? '') === 'capture' && ($status['fraud_status'] ?? '') === 'accept');
        if ($paid) {
            DB::transaction(function () use ($order) {
                $locked = Order::lockForUpdate()->findOrFail($order->id);
                if ($locked->payment_status === 'PAID') {
                    return;
                }
                $locked->payment_status = 'PAID';
                if ($locked->project_status === 'Menunggu Pembayaran') {
                    $locked->project_status = 'Sedang Dikerjakan';
                    $locked->progress = max(20, $locked->progress);
                }
                $locked->save();
                $locked->invoice()->update(['status' => 'PAID']);
            });
        }
        return response()->json(['success' => true]);
    }
}
