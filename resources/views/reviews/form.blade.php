@extends('layouts.app')

@section('title', __('reviews.write_review'))

{{--
  المتغيرات المطلوبة:
  $review     : null عند الإنشاء، أو موديل Review عند التعديل
  $booking_id : رقم الحجز (عند الإنشاء)
  $booking    : (اختياري) بيانات الحجز: service_name, start_time
--}}

@section('content')
@php
    $isEdit  = isset($review) && $review;
    $current = old('rating', $isEdit ? $review->rating : null);
@endphp

<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <h1 class="mb-3">{{ $isEdit ? __('reviews.edit_review') : __('reviews.write_review') }}</h1>

        @if(!empty($booking))
            <p class="text-muted">{{ $booking['service_name'] }} · {{ $booking['start_time'] }}</p>
        @endif

        <div class="card">
            <div class="card-body">
                <form method="POST"
                      action="{{ $isEdit ? url('/reviews/' . $review->id) : url('/reviews') }}">
                    @csrf
                    @if($isEdit) @method('PATCH') @endif

                    @unless($isEdit)
                        <input type="hidden" name="booking_id" value="{{ old('booking_id', $booking_id) }}">
                    @endunless

                    {{-- التقييم 1-5 --}}
                    <fieldset class="mb-4 gb-rate">
                        <legend class="form-label fs-6">{{ __('reviews.rating') }}</legend>
                        <div class="d-flex flex-wrap gap-2">
                            @for($i = 1; $i <= 5; $i++)
                                <input type="radio" class="btn-check" name="rating" id="rating{{ $i }}"
                                       value="{{ $i }}" autocomplete="off" required
                                       {{ (int)$current === $i ? 'checked' : '' }}>
                                <label class="btn btn-outline-secondary" for="rating{{ $i }}">{{ $i }} ★</label>
                            @endfor
                        </div>
                    </fieldset>

                    {{-- التعليق --}}
                    <div class="mb-4">
                        <label for="comment" class="form-label">{{ __('reviews.comment') }}</label>
                        <textarea id="comment" name="comment" rows="4" maxlength="1000"
                                  class="form-control @error('comment') is-invalid @enderror"
                                  placeholder="{{ __('reviews.comment_placeholder') }}">{{ old('comment', $isEdit ? $review->comment : '') }}</textarea>
                        @error('comment')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">{{ __('reviews.save') }}</button>
                        <a href="{{ url('/reviews/my') }}" class="btn btn-outline-secondary">{{ __('reviews.cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
