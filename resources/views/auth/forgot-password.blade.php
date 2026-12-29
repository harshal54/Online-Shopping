@extends('layouts.app')

@section('meta_title', 'Forgot Password — ShoeStore')

@section('content')
<div class="mx-auto max-w-md px-4 py-12 sm:px-6">
    <div class="rounded-2xl border border-gray-200 bg-white p-8 shadow-xs">
        <div class="text-center">
            <h1 class="text-2xl font-extrabold text-gray-900">Forgot Password?</h1>
            <p class="mt-1.5 text-sm text-gray-500">Enter your email address and we will send you a password reset link.</p>
        </div>

        <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Email Address *</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="you@example.com"
                    class="mt-1.5 w-full rounded-lg border {{ $errors->has('email') ? 'border-red-500' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
                @error('email')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-white shadow-xs hover:bg-red-700 transition"
            >
                Email Password Reset Link
            </button>
        </form>

        <div class="mt-6 border-t border-gray-100 pt-5 text-center text-sm text-gray-600">
            <a href="{{ route('login') }}" class="font-semibold text-primary hover:underline">&larr; Back to Sign In</a>
        </div>
    </div>
</div>
@endsection

