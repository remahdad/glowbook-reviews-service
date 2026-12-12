@extends('layouts.app')

@section('title', __('reviews.my_reviews'))

{{--
  المتغيرات المطلوبة من الـ Controller:
  $eligibleBookings : حجوزات مكتملة بدون تقييم (من Bookings API) — كل عنصر: id, service_name, start_time
  $reviews          : تقييمات العميل الحالي (من reviews_db)
--}}

@section('content')
<h1 class="mb-4">{{ __('reviews.my_reviews') }}</h1>

{{-- حجوزات مكتملة تنتظر تقييم --}}
<section class="mb-5" aria-labelledby="pending-title">
    <h2 id="pending-title" class="h4 mb-3">{{ __('reviews.pending_title') }}</h2>

    @forelse($eligibleBookings as $booking)
        <div class="card mb-2">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong>{{ $booking['service_name'] }}</strong>
                    <div class="text-muted small">{{ $booking['start_time'] }}</div>
                </div>
                <a class="btn btn-primary" href="{{ url('/reviews/create?booking_id=' . $booking['id']) }}">
                    {{ __('reviews.write_review') }}
                </a>
            </div>
        </div>
    @empty
        <p class="text-muted">{{ __('reviews.no_pending') }}</p>
    @endforelse
</section>

{{-- تقييماتي --}}
<section aria-labelledby="mine-title">
    <h2 id="mine-title" class="h4 mb-3">{{ __('reviews.submitted_title') }}</h2>

    @forelse($reviews as $review)
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <div class="gb-stars" aria-label="{{ __('reviews.rating_of', ['n' => $review->rating]) }}">
                            {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                        </div>
                        <small class="text-muted">
                            {{ __('reviews.booking_no') }} #{{ $review->booking_id }} ·
                            {{ $review->created_at->format('Y-m-d') }}
                        </small>
                    </div>

                    @if($review->is_hidden)
                        <span class="badge badge-hidden">{{ __('reviews.hidden') }}</span>
                    @endif
                </div>

                @if($review->comment)
                    <p class="mt-3 mb-3">{{ $review->comment }}</p>
                @endif

                <div class="d-flex gap-2 mt-2">
                    <a class="btn btn-outline-primary btn-sm" href="{{ url('/reviews/' . $review->id . '/edit') }}">
                        {{ __('reviews.edit') }}
                    </a>
                    <form method="POST" action="{{ url('/reviews/' . $review->id) }}"
                          onsubmit="return confirm('{{ __('reviews.confirm_delete') }}')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" type="submit">{{ __('reviews.delete') }}</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <p class="text-muted">{{ __('reviews.no_reviews') }}</p>
    @endforelse
</section>
@endsection