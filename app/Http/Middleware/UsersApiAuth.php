<?php

namespace App\Http\Middleware;

use App\Services\ServiceClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * يتحقق من التوكن عبر Users API (GET /api/me).
 * - طلبات الـ API: التوكن من Authorization: Bearer ...
 * - صفحات الويب: التوكن من session('api_token') (يحفظه تسجيل الدخول عند هنان)
 * ويحط بيانات المستخدم في $request->attributes: auth_user, auth_token
 */
class UsersApiAuth
{
    public function __construct(private ServiceClient $api) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?? session('api_token');
        $user  = $token ? $this->api->getUser($token) : null;

        if (!$user || ($user['is_active'] ?? true) === false) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }
            return redirect('/login');
        }

        $request->attributes->set('auth_user', $user);
        $request->attributes->set('auth_token', $token);

        return $next($request);
    }
}
