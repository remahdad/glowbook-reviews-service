<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * يتواصل مع الخدمات الثانية عبر REST API (لا يوجد وصول مباشر لقواعد بياناتها).
 * الروابط من config/services.php
 */
class ServiceClient
{
    private function http(string $token): PendingRequest
    {
        return Http::withToken($token)->acceptJson()->timeout(5);
    }

    /** بعض الـ APIs ترجّع {data: {...}} وبعضها ترجّع الكائن مباشرة */
    private function unwrap(mixed $json): mixed
    {
        return is_array($json) && array_key_exists('data', $json) ? $json['data'] : $json;
    }

    /** Users API: هوية المستخدم ودوره. يرجّع null لو التوكن غير صالح. */
    public function getUser(string $token): ?array
    {
        try {
            $res = $this->http($token)->get(config('services.users.url') . '/api/me');
        } catch (ConnectionException $e) {
            Log::warning('Users API unreachable: ' . $e->getMessage());
            abort(503, __('reviews.err_service_down'));
        }

        return $res->successful() ? $this->unwrap($res->json()) : null;
    }

    /** Bookings API: حجز واحد. يرجّع null لو غير موجود أو غير مسموح. */
    public function getBooking(int $id, string $token): ?array
    {
        try {
            $res = $this->http($token)->get(config('services.bookings.url') . "/api/bookings/{$id}");
        } catch (ConnectionException $e) {
            Log::warning('Bookings API unreachable: ' . $e->getMessage());
            abort(503, __('reviews.err_service_down'));
        }

        return $res->successful() ? $this->unwrap($res->json()) : null;
    }

    /** Bookings API: الحجوزات المكتملة (الـ API نفسه يفلتر حسب المستخدم). */
    public function getCompletedBookings(string $token): array
    {
        try {
            $res = $this->http($token)->get(config('services.bookings.url') . '/api/bookings', [
                'status' => 'completed',
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Bookings API unreachable: ' . $e->getMessage());
            return []; // الصفحة تعرض قائمة فاضية بدل ما تنهار
        }

        return $res->successful() ? (array) $this->unwrap($res->json()) : [];
    }
}
