<?php

namespace App\Services;

use App\Models\Review;
use App\Models\ReviewReport;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * كل قواعد المشروع هنا، ويستخدمها الـ API Controller والـ Page Controller.
 * $user = ['id' => .., 'role' => 'customer|admin|beautician', ...] من Users API
 */
class ReviewService
{
    public function __construct(private ServiceClient $api) {}

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __($key)]);
    }

    /** إضافة تقييم: عميلة + حجزها + مكتمل + تقييم واحد فقط */
    public function create(array $user, string $token, array $data): Review
    {
        abort_unless($user['role'] === 'customer', 403, __('reviews.err_forbidden'));

        $bookingId = (int) $data['booking_id'];
        $booking = $this->api->getBooking($bookingId, $token);

        if (!$booking) {
            $this->fail('booking_id', 'reviews.err_booking_not_found');
        }
        abort_unless((int) ($booking['customer_id'] ?? 0) === (int) $user['id'], 403, __('reviews.err_not_owner'));

        if (($booking['status'] ?? null) !== 'completed') {
            $this->fail('booking_id', 'reviews.err_not_completed');
        }
        if (Review::where('booking_id', $bookingId)->exists()) {
            $this->fail('booking_id', 'reviews.err_already_reviewed');
        }

        try {
            return Review::create([
                'booking_id'  => $bookingId,
                'customer_id' => $user['id'],
                'rating'      => $data['rating'],
                'comment'     => $data['comment'] ?? null,
            ]);
        } catch (UniqueConstraintViolationException) {
            // حماية لو ضغطت مرتين بنفس اللحظة (unique على booking_id)
            $this->fail('booking_id', 'reviews.err_already_reviewed');
        }
    }

    /** تعديل: صاحبة التقييم فقط */
    public function update(array $user, Review $review, array $data): Review
    {
        abort_unless($review->customer_id === (int) $user['id'], 403, __('reviews.err_not_owner'));

        $review->update(Arr::only($data, ['rating', 'comment']));
        return $review->refresh();
    }

    /** حذف: صاحبة التقييم أو الأدمن */
    public function delete(array $user, Review $review): void
    {
        $isOwner = $review->customer_id === (int) $user['id'];
        abort_unless($isOwner || $user['role'] === 'admin', 403, __('reviews.err_forbidden'));

        $review->delete();
    }

    /** إخفاء/إظهار: الأدمن فقط */
    public function toggleHidden(array $user, Review $review): Review
    {
        abort_unless($user['role'] === 'admin', 403, __('reviews.err_forbidden'));

        $review->update(['is_hidden' => !$review->is_hidden]);
        return $review;
    }

    /** بلاغ عن تقييم مسيء (اختياري) */
    public function report(array $user, Review $review, string $reason): ReviewReport
    {
        if ($review->reports()->where('reporter_id', $user['id'])->exists()) {
            $this->fail('reason', 'reviews.err_already_reported');
        }

        return $review->reports()->create([
            'reporter_id' => $user['id'],
            'reason'      => $reason,
            'status'      => 'pending',
        ]);
    }
}
