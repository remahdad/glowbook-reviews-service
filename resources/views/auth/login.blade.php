@extends('layouts.app')

@section('title', __('reviews.login'))

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-6 col-lg-4">
        <h1 class="mb-3">{{ __('reviews.login') }}</h1>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ url('/login') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">{{ __('reviews.email') }}</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                               class="form-control" required autofocus autocomplete="username" dir="ltr">
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">{{ __('reviews.password') }}</label>
                        <input id="password" type="password" name="password"
                               class="form-control" required autocomplete="current-password" dir="ltr">
                    </div>

                    <button type="submit" class="btn btn-primary w-100">{{ __('reviews.login') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
