<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ReviewReport;
use App\Services\ReviewService;
use App\Services\ServiceClient;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

/**
 * صفحات الويب (Blade) لخدمة Reviews.
 * تستخدم نفس ReviewService عشان القواعد تكون واحدة في الـ API والصفحات.
 */
class ReviewPageController extends Controller
{
    public function __construct(private ReviewService $reviews, private ServiceClient $api) {}

    private function user(Request $r): array
    {
        return $r->attributes->get('auth_user');
    }

    private function token(Request $r): string
    {
        return $r->attributes->get('auth_token');
    }

    /** Bookings API يرجّع الخدمة داخل service: {name} (وليس service_name) */
    private function serviceName(array $b): string
    {
        return $b['service']['name'] ?? $b['service_name'] ?? ('#' . ($b['service_id'] ?? ''));
    }

    /** Bookings API يرجّع الوقت بصيغة ISO (UTC)، نعرضه بتوقيت التطبيق */
    private function formatTime(?string $value): string
    {
        if (!$value) {
            return '';
        }
        try {
            return Carbon::parse($value)->setTimezone(config('app.timezone'))->format('Y-m-d H:i');
        } catch (\Throwable) {
            return $value;
        }
    }

    /** GET /reviews/my — لوحة العميلة */
    public function my(Request $request): View
    {
        $user = $this->user($request);
        abort_unless($user['role'] === 'customer', 403);

        $reviews  = Review::where('customer_id', $user['id'])->latest()->get();
        $reviewed = $reviews->pluck('booking_id')->all();

        $eligible = collect($this->api->getCompletedBookings($this->token($request)))
            ->filter(fn ($b) => (int) ($b['customer_id'] ?? 0) === (int) $user['id']
                                && !in_array($b['id'], $reviewed))
            ->map(fn ($b) => [
                'id'           => $b['id'],
                'service_name' => $this->serviceName($b),
                'start_time'   => $this->formatTime($b['start_time'] ?? null),
            ])
            ->values();

        return view('reviews.my', [
            'reviews'         => $reviews,
            'eligibleBookings' => $eligible,
        ]);
    }

    /** GET /reviews/create?booking_id= */
    public function create(Request $request): View
    {
        abort_unless($this->user($request)['role'] === 'customer', 403);

        $bookingId = $request->integer('booking_id');
        $booking   = $this->api->getBooking($bookingId, $this->token($request));
        abort_if(!$booking, 404);

        return view('reviews.form', [
            'review'     => null,
            'booking_id' => $bookingId,
            'booking'    => [
                'service_name' => $this->serviceName($booking),
                'start_time'   => $this->formatTime($booking['start_time'] ?? null),
            ],
        ]);
    }

    /** POST /reviews */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'booking_id' => ['required', 'integer'],
            'rating'     => ['required', 'integer', 'between:1,5'],
            'comment'    => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reviews->create($this->user($request), $this->token($request), $data);

        return redirect('/reviews/my')->with('success', __('reviews.saved'));
    }

    /** GET /reviews/{review}/edit */
    public function edit(Request $request, Review $review): View
    {
        abort_unless($review->customer_id === (int) $this->user($request)['id'], 403);

        return view('reviews.form', [
            'review'     => $review,
            'booking_id' => $review->booking_id,
            'booking'    => null,
        ]);
    }

    /** PATCH /reviews/{review} */
    public function update(Request $request, Review $review): RedirectResponse
    {
        $data = $request->validate([
            'rating'  => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reviews->update($this->user($request), $review, $data);

        return redirect('/reviews/my')->with('success', __('reviews.updated'));
    }

    /** DELETE /reviews/{review} */
    public function destroy(Request $request, Review $review): RedirectResponse
    {
        $user = $this->user($request);
        $this->reviews->delete($user, $review);

        return redirect($user['role'] === 'admin' ? '/admin/reviews' : '/reviews/my')
            ->with('success', __('reviews.deleted'));
    }

    /** PATCH /reviews/{review}/toggle-hidden */
    public function toggleHidden(Request $request, Review $review): RedirectResponse
    {
        $this->reviews->toggleHidden($this->user($request), $review);

        return back()->with('success', __('reviews.visibility_changed'));
    }

    /** GET /admin/reviews */
    public function admin(Request $request): View
    {
        abort_unless($this->user($request)['role'] === 'admin', 403);

        return view('reviews.admin', [
            'reviews'        => Review::latest()->paginate(15),
            'average'        => (float) Review::visible()->avg('rating'),
            'total'          => Review::count(),
            'hiddenCount'    => Review::where('is_hidden', true)->count(),
            'pendingReports' => ReviewReport::where('status', 'pending')->count(),
        ]);
    }
}
