<?php

namespace App\Services;

use App\Models\ThanhToanCoc;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class PayOS
{
    public function sanSang(): bool
    {
        return filled(config('services.payos.client_id'))
            && filled(config('services.payos.api_key'))
            && filled(config('services.payos.checksum_key'));
    }

    public function taoLink(ThanhToanCoc $giaoDich, string $urlQuayVe): array
    {
        $duLieu = [
            'amount' => $giaoDich->so_tien,
            'cancelUrl' => $urlQuayVe,
            'description' => 'DAT COC',
            'orderCode' => $giaoDich->order_code,
            'returnUrl' => $urlQuayVe,
        ];
        $duLieu['signature'] = $this->chuKy($duLieu);
        $duLieu['expiredAt'] = $giaoDich->het_han_luc->timestamp;
        $link = $this->goiApi('POST', '/v2/payment-requests', $duLieu);

        $url = $link['checkoutUrl'] ?? '';
        $id = $link['paymentLinkId'] ?? null;
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false
            || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_HOST) !== 'pay.payos.vn'
            || ! is_string($id) || $id === '' || strlen($id) > 255
            || ($link['orderCode'] ?? null) !== $giaoDich->order_code
            || ($link['amount'] ?? null) !== $giaoDich->so_tien
            || ($link['currency'] ?? null) !== 'VND') {
            throw $this->loiKetNoi();
        }

        $qr = $link['qrCode'] ?? null;
        if (! is_string($qr) || $qr === '' || strlen($qr) > 1600) {
            unset($link['qrCode']);
        }

        return $link;
    }

    public function xemLink(ThanhToanCoc $giaoDich): array
    {
        $link = $this->goiApi('GET', '/v2/payment-requests/'.$giaoDich->order_code);
        if (($link['orderCode'] ?? null) !== $giaoDich->order_code
            || ($link['amount'] ?? null) !== $giaoDich->so_tien
            || ($link['id'] ?? null) !== $giaoDich->payment_link_id
            || ! is_int($link['amountPaid'] ?? null) || $link['amountPaid'] < 0
            || ! is_string($link['status'] ?? null)) {
            throw $this->loiKetNoi();
        }

        return $link;
    }

    public function webhookDaXacThuc(string $noiDung): array
    {
        abort_unless(filled(config('services.payos.checksum_key')), 503);
        $webhook = json_decode($noiDung, true);
        $duLieu = $webhook['data'] ?? null;
        $chuKy = $webhook['signature'] ?? null;

        abort_unless(is_array($duLieu) && is_string($chuKy)
            && hash_equals($this->chuKy($duLieu), $chuKy), 400, 'Chữ ký payOS không hợp lệ.');

        return $duLieu;
    }

    private function goiApi(string $method, string $path, array $duLieu = []): array
    {
        try {
            $client = Http::baseUrl('https://api-merchant.payos.vn')
                ->acceptJson()
                ->withoutRedirecting()
                ->withHeaders([
                    'x-client-id' => config('services.payos.client_id'),
                    'x-api-key' => config('services.payos.api_key'),
                ])
                ->connectTimeout(3)
                ->timeout(8);
            $phanHoi = $client->send($method, $path, $duLieu ? ['json' => $duLieu] : []);
        } catch (ConnectionException) {
            throw $this->loiKetNoi();
        }

        if (! $phanHoi->successful() || $phanHoi->json('code') !== '00' || ! is_array($phanHoi->json('data'))) {
            throw $this->loiKetNoi();
        }

        return $phanHoi->json('data');
    }

    private function chuKy(array $duLieu): string
    {
        ksort($duLieu, SORT_STRING);
        $cap = [];
        foreach ($duLieu as $ten => $giaTri) {
            if (in_array($giaTri, [null, 'null', 'undefined'], true)) {
                $giaTri = '';
            } elseif (is_array($giaTri)) {
                $giaTri = array_map(function ($phanTu) {
                    if (is_array($phanTu)) {
                        ksort($phanTu, SORT_STRING);
                    }

                    return $phanTu;
                }, $giaTri);
                $giaTri = json_encode($giaTri, JSON_UNESCAPED_UNICODE);
            }
            $cap[] = $ten.'='.$giaTri;
        }

        return hash_hmac('sha256', implode('&', $cap), config('services.payos.checksum_key'));
    }

    private function loiKetNoi(): ValidationException
    {
        return ValidationException::withMessages([
            'thanh_toan' => 'Chưa lấy được thông tin từ payOS. Vui lòng thử lại.',
        ]);
    }
}
