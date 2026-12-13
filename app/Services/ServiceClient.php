<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * يتواصل مع الخدمات الثانية عبر REST API (لا يوجد وصول مباشر لقواعد بياناتها).
 * الروابط من config/services.php
 */
class ServiceClient
{
    /** يقبل USERS_API_URL بدون /api أو معه (سارة تكتبه مع /api) */
    private function base(string $key): string
    {
        return preg_replace('#/api/?$#', '', rtrim((string) config("services.$key.url"), '/'));
    }

    private function http(string $token): PendingRequest
    {
        return Http::withToken($token)->acceptJson()->timeout(5);
    }

    /** بعض الـ APIs ترجّع {data: {...}} وبعضها ترجّع الكائن مباشرة */
    private function unwrap(mixed $json): mixed
    {
        return is_array($json) && array_key_exists('data', $json) ? $json['data'] : $json;
    }

    /**
     * Users API: تسجيل الدخول (POST /api/login) ويرجّع التوكن وبيانات المستخدمة.
     * @return array{token: string, user: array}
     */
    public function login(string $email, string $password): array
    {
        try {
            $res = Http::acceptJson()->timeout(5)->post($this->base('users') . '/api/login', [
                'email'    => $email,
                'password' => $password,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Users API unreachable: ' . $e->getMessage());
            abort(503, __('reviews.err_service_down'));
        }

        if ($res->status() === 429) {
            throw ValidationException::withMessages(['email' => __('reviews.err_login_throttled')]);
        }
        if ($res->status() === 403) {
            throw ValidationException::withMessages(['email' => __('reviews.err_account_inactive')]);
        }
        if (in_array($res->status(), [401, 422], true)) {
            throw ValidationException::withMessages(['email' => __('reviews.err_invalid_credentials')]);
        }
        if (!$res->successful() || !is_string($res->json('token'))) {
            Log::warning('Users API login unexpected response: ' . $res->status());
            abort(502, __('reviews.err_service_down'));
        }

        return ['token' => $res->json('token'), 'user' => (array) $res->json('user')];
    }

    /** Users API: إلغاء التوكن (POST /api/logout). الفشل هنا غير مهم. */
    public function logout(string $token): void
    {
        try {
            $this->http($token)->post($this->base('users') . '/api/logout');
        } catch (ConnectionException) {
            // نكمل تسجيل الخروج محلياً حتى لو الخدمة غير متاحة
        }
    }

    /** Users API: هوية المستخدم ودوره. يرجّع null لو التوكن غير صالح. */
    public function getUser(string $token): ?array
    {
        try {
            $res = $this->http($token)->get($this->base('users') . '/api/me');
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
            $res = $this->http($token)->get($this->base('bookings') . "/api/bookings/{$id}");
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
            $res = $this->http($token)->get($this->base('bookings') . '/api/bookings', [
                'status' => 'completed',
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Bookings API unreachable: ' . $e->getMessage());
            return []; // الصفحة تعرض قائمة فاضية بدل ما تنهار
        }

        return $res->successful() ? (array) $this->unwrap($res->json()) : [];
    }
}

