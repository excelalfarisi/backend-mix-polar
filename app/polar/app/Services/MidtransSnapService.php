<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransSnapService
{
    public function createTransaction(string $gatewayOrderId, int $amount, string $title, array $customer): array
    {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi pada file .env.');
        }
        if ($amount < 1) {
            throw new RuntimeException('Nominal tagihan harus lebih besar dari nol.');
        }

        $customerDetails = [
            'first_name' => mb_substr(trim((string)($customer['name'] ?? 'Klien POLAR')) ?: 'Klien POLAR', 0, 50),
        ];
        $customerEmail = trim((string)($customer['email'] ?? ''));
        $customerPhone = trim((string)($customer['phone'] ?? ''));
        if ($customerEmail !== '') $customerDetails['email'] = $customerEmail;
        if ($customerPhone !== '') $customerDetails['phone'] = $customerPhone;

        $payload = [
            'transaction_details' => [
                'order_id' => $gatewayOrderId,
                'gross_amount' => $amount,
            ],
            'item_details' => [[
                'id' => substr('POLAR-'.$gatewayOrderId, 0, 50),
                'price' => $amount,
                'quantity' => 1,
                'name' => mb_substr(trim($title) ?: 'Jasa Freelance POLAR', 0, 50),
            ]],
            'customer_details' => $customerDetails,
            'enabled_payments' => config('midtrans.enabled_payments', ['other_qris', 'bni_va']),
        ];

        $response = Http::acceptJson()
            ->asJson()
            ->withBasicAuth($serverKey, '')
            ->timeout(25)
            ->post(rtrim((string) config('midtrans.snap_base_url'), '/').'/snap/v1/transactions', $payload);

        $body = $response->json();
        if (! $response->successful() || ! is_array($body) || empty($body['token']) || empty($body['redirect_url'])) {
            $messages = is_array($body) ? ($body['error_messages'] ?? []) : [];
            $detail = is_array($messages) ? implode('; ', $messages) : '';
            throw new RuntimeException('Midtrans gagal membuat halaman pembayaran'.($detail !== '' ? ': '.$detail : ' (HTTP '.$response->status().').'));
        }

        return [
            'token' => (string) $body['token'],
            'redirect_url' => (string) $body['redirect_url'],
            'raw_response' => $body,
        ];
    }

    public function getTransactionStatus(string $gatewayOrderId): array
    {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi.');
        }

        $response = Http::acceptJson()
            ->withBasicAuth($serverKey, '')
            ->timeout(15)
            ->get(rtrim((string) config('midtrans.api_base_url'), '/').'/v2/'.rawurlencode($gatewayOrderId).'/status');

        if (! $response->successful() || ! is_array($response->json())) {
            throw new RuntimeException('Midtrans Get Status API belum dapat memverifikasi transaksi (HTTP '.$response->status().').');
        }

        return $response->json();
    }
}
