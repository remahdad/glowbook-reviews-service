@extends('layouts.app')

@section('title', __('reviews.admin_title'))

{{--
  المتغيرات المطلوبة:
  $reviews        : كل التقييمات (paginate)
  $average        : متوسط التقييم (للتقييمات الظاهرة)
  $total          : عدد التقييمات
  $hiddenCount    : عدد التقييمات المخفية
  $pendingReports : عدد البلاغات المعلقة
--}}

@section('content')
<h1 class="mb-4">{{ __('reviews.admin_title') }}</h1>

{{-- بطاقات الملخص --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card gb-stat"><div class="card-body">
            <div class="num">{{ number_format($average, 1) }} ★</div>
            <div class="text-muted small">{{ __('reviews.average') }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card gb-stat"><div class="card-body">
            <div class="num">{{ $total }}</div>
            <div class="text-muted small">{{ __('reviews.total') }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card gb-stat"><div class="card-body">
            <div class="num">{{ $hiddenCount }}</div>
            <div class="text-muted small">{{ __('reviews.hidden_count') }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card gb-stat"><div class="card-body">
            <div class="num">{{ $pendingReports }}</div>
            <div class="text-muted small">{{ __('reviews.pending_reports') }}</div>
        </div></div>
    </div>
</div>

{{-- جدول الإشراف --}}
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">{{ __('reviews.booking_no') }}</th>
                    <th scope="col">{{ __('reviews.customer') }}</th>
                    <th scope="col">{{ __('reviews.rating') }}</th>
                    <th scope="col">{{ __('reviews.comment') }}</th>
                    <th scope="col">{{ __('reviews.status') }}</th>
                    <th scope="col">{{ __('reviews.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reviews as $review)
                    <tr>
                        <td>{{ $review->id }}</td>
                        <td>#{{ $review->booking_id }}</td>
                        <td>{{ $review->customer_name ?? ('#' . $review->customer_id) }}</td>
                        <td class="gb-stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</td>
                        <td style="max-width: 280px;">{{ \Illuminate\Support\Str::limit($review->comment, 80) }}</td>
                        <td>
                            @if($review->is_hidden)
                                <span class="badge badge-hidden">{{ __('reviews.hidden') }}</span>
                            @else
                                <span class="badge badge-visible">{{ __('reviews.visible') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                {{-- إخفاء / إظهار --}}
                                <form method="POST" action="{{ url('/reviews/' . $review->id . '/toggle-hidden') }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-outline-primary btn-sm" type="submit">
                                        {{ $review->is_hidden ? __('reviews.show') : __('reviews.hide') }}
                                    </button>
                                </form>
                                {{-- حذف --}}
                                <form method="POST" action="{{ url('/reviews/' . $review->id) }}"
                                      onsubmit="return confirm('{{ __('reviews.confirm_delete') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm" type="submit">{{ __('reviews.delete') }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">{{ __('reviews.no_reviews') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{--{{ $reviews->links()}} --}}
</div>
@endsection
