<?php

namespace App\Http\Middleware;

use App\Services\ServiceClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * يتحقق من التوكن عبر Users API (GET /api/me).
 * - طلبات الـ API: التوكن من Authorization: Bearer ...
 * - صفحات الويب: التوكن من session('api_token'). يوصل من إحدى طريقتين:
 *     1) صفحة /login في هذه الخدمة (تأخذه من Users API)
 *     2) تسليم من خدمة Users: /reviews/my?token=...  (نتحقق منه، نحفظه، ونحذفه من الرابط)
 * ويحط بيانات المستخدم في $request->attributes: auth_user, auth_token
 */
class UsersApiAuth
{
    public function __construct(private ServiceClient $api) {}

    public function handle(Request $request, Closure $next): Response
    {
        // تسليم التوكن من خدمة أخرى عبر الرابط (صفحات الويب فقط، GET فقط)
        $handoff = $request->query('token');
        if ($request->isMethod('get') && $request->hasSession() && is_string($handoff) && $handoff !== '') {
            $handoffUser = $this->api->getUser($handoff);

            if ($handoffUser && ($handoffUser['is_active'] ?? true) !== false) {
                $request->session()->regenerate();
                $request->session()->put('api_token', $handoff);

                // نعيد التوجيه لنفس الصفحة بدون التوكن عشان ما يبقى في شريط العنوان والسجل
                return redirect($request->fullUrlWithoutQuery('token'));
            }
        }

        $token = $request->bearerToken() ?? session('api_token');
        $user  = $token ? $this->api->getUser($token) : null;

        if (!$user || ($user['is_active'] ?? true) === false) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }
            // توكن منتهي أو غير صالح: ننظفه عشان ما نعلق في حلقة
            session()->forget('api_token');
            return redirect('/login');
        }

        $request->attributes->set('auth_user', $user);
        $request->attributes->set('auth_token', $token);

        return $next($request);
    }
}
