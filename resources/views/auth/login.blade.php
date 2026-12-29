@extends('layouts.app')

@section('meta_title', 'Sign In — ShoeStore')

@section('content')
<div class="mx-auto max-w-md px-4 py-12 sm:px-6">
    <div class="rounded-2xl border border-gray-200 bg-white p-8 shadow-xs">
        <div class="text-center">
            <h1 class="text-2xl font-extrabold text-gray-900">Welcome Back</h1>
            <p class="mt-1.5 text-sm text-gray-500">Sign in to your ShoeStore account</p>
        </div>

        <form action="{{ route('login.submit') }}" method="POST" class="mt-6 space-y-5">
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

            <div data-field-group>
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Password *</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-primary hover:underline">
                        Forgot password?
                    </a>
                </div>
                <div class="relative mt-1.5">
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        placeholder="••••••••"
                        class="w-full rounded-lg border {{ $errors->has('password') ? 'border-red-500' : 'border-gray-300' }} py-2.5 pl-3.5 pr-10 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                    >
                    <button
                        type="button"
                        data-toggle-password="password"
                        aria-label="Toggle password visibility"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-700 focus:outline-none"
                    >
                        <svg data-eye-open class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg data-eye-closed class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-gray-300 text-primary focus:ring-primary">
                    <span>Remember me</span>
                </label>
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-white shadow-xs hover:bg-red-700 transition"
            >
                Sign In
            </button>
        </form>

        <div class="mt-6 border-t border-gray-100 pt-5 text-center text-sm text-gray-600">
            Don't have an account?
            <a href="{{ route('register') }}" class="font-semibold text-primary hover:underline">Create an account</a>
        </div>
    </div>
</div>
@endsection

