<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * REST API (JSON) لخدمة Reviews — يُستخدم من الخدمات الأخرى ومن عميل خارجي.
 */
class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    private function user(Request $r): array
    {
        return $r->attributes->get('auth_user');
    }

    /** GET /api/reviews?booking_id=  → التقييمات + المتوسط */
    public function index(Request $request): JsonResponse
    {
        $query = Review::query();

        // غير الأدمن يشوف التقييمات الظاهرة فقط
        if ($this->user($request)['role'] !== 'admin') {
            $query->visible();
        }
        if ($request->filled('booking_id')) {
            $query->where('booking_id', $request->integer('booking_id'));
        }

        $average = (clone $query)->avg('rating');

        return response()->json([
            'average' => $average ? round($average, 2) : null,
            'count'   => (clone $query)->count(),
            'reviews' => $query->latest()->paginate(15),
        ]);
    }

    /** POST /api/reviews */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'booking_id' => ['required', 'integer'],
            'rating'     => ['required', 'integer', 'between:1,5'],
            'comment'    => ['nullable', 'string', 'max:1000'],
        ]);

        $review = $this->reviews->create(
            $this->user($request),
            $request->attributes->get('auth_token'),
            $data
        );

        return response()->json($review, 201);
    }

    /** PATCH /api/reviews/{review} */
    public function update(Request $request, Review $review): JsonResponse
    {
        $data = $request->validate([
            'rating'  => ['sometimes', 'required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json($this->reviews->update($this->user($request), $review, $data));
    }

    /** DELETE /api/reviews/{review} */
    public function destroy(Request $request, Review $review): JsonResponse
    {
        $this->reviews->delete($this->user($request), $review);
        return response()->json(null, 204);
    }

    /** PATCH /api/reviews/{review}/toggle-hidden  (أدمن) */
    public function toggleHidden(Request $request, Review $review): JsonResponse
    {
        return response()->json($this->reviews->toggleHidden($this->user($request), $review));
    }

    /** POST /api/reviews/{review}/reports  (اختياري) */
    public function report(Request $request, Review $review): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return response()->json($this->reviews->report($this->user($request), $review, $data['reason']), 201);
    }
}
