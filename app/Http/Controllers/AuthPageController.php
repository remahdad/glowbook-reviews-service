<?php

namespace App\Http\Controllers;

use App\Services\ServiceClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * تسجيل الدخول لصفحات الويب: نأخذ توكن من Users API (POST /api/login)
 * ونحفظه في الجلسة، ثم UsersApiAuth يستخدمه في كل طلب.
 */
class AuthPageController extends Controller
{
    public function __construct(private ServiceClient $api) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $result = $this->api->login($data['email'], $data['password']);
        $role   = $result['user']['role'] ?? null;

        // الـ beautician ما لها صلاحية على التقييمات
        if (!in_array($role, ['customer', 'admin'], true)) {
            $this->api->logout($result['token']);
            throw ValidationException::withMessages(['email' => __('reviews.err_role_not_allowed')]);
        }

        $request->session()->regenerate();
        $request->session()->put('api_token', $result['token']);

        return redirect($role === 'admin' ? '/admin/reviews' : '/reviews/my');
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($token = $request->session()->get('api_token')) {
            $this->api->logout($token);
        }
        $request->session()->forget('api_token');
        $request->session()->regenerate();

        return redirect('/login');
    }
}
