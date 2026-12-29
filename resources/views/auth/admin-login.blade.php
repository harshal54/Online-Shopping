<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Admin Login — {{ config('app.name', 'ShoeStore') }}</title>

    <!-- Tailwind CSS via CDN ONLY -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#ef233c',
                        admin: '#2563eb'
                    }
                }
            }
        }
    </script>

    <!-- Toastr CSS via CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        #toast-container > .toast {
            opacity: 1 !important;
            border-radius: 0.75rem !important;
            padding: 15px 15px 15px 50px !important;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.25), 0 8px 10px -6px rgba(15, 23, 42, 0.15) !important;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 0.875rem;
        }
        #toast-container > .toast-success { background-color: #059669 !important; }
        #toast-container > .toast-error { background-color: #dc2626 !important; }
        #toast-container > .toast-info { background-color: #2563eb !important; }
        #toast-container > .toast-warning { background-color: #d97706 !important; }
        .toast-title { font-weight: 700 !important; font-size: 0.875rem !important; margin-bottom: 2px; }
        .toast-message { font-weight: 500 !important; line-height: 1.4; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center bg-[#0f172a] px-4 py-12 text-gray-900 antialiased">
    <x-alerts />

    <div class="w-full max-w-md">
        <div class="mb-6 text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center text-3xl font-extrabold tracking-tight text-white">
                <span>Shoe</span><span class="text-primary">Store</span>
            </a>
            <p class="mt-1 text-xs font-semibold uppercase tracking-widest text-slate-400">Administrator Portal</p>
        </div>

        <div class="rounded-2xl bg-white p-8 shadow-2xl">
            <h1 class="text-xl font-bold text-gray-900">Sign in to Admin</h1>
            <p class="mt-1 text-sm text-gray-500">Restricted to authorized ShoeStore administrators.</p>

            <form action="{{ route('admin.login.submit') }}" method="POST" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Admin Email *</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        placeholder="admin@example.com"
                        class="mt-1.5 w-full rounded-lg border {{ $errors->has('email') ? 'border-red-500' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none focus:ring-2 focus:ring-admin/20"
                    >
                    @error('email')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div data-field-group>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Password *</label>
                    <div class="relative mt-1.5">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            placeholder="••••••••"
                            class="w-full rounded-lg border {{ $errors->has('password') ? 'border-red-500' : 'border-gray-300' }} py-2.5 pl-3.5 pr-10 text-sm text-gray-900 focus:border-admin focus:outline-none focus:ring-2 focus:ring-admin/20"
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
                        <input type="checkbox" name="remember" value="1" class="rounded border-gray-300 text-admin focus:ring-admin">
                        <span>Keep me signed in</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-admin px-5 py-3 text-sm font-semibold text-white shadow-xs hover:bg-blue-700 transition"
                >
                    Sign In to Dashboard
                </button>
            </form>
        </div>

        <div class="mt-6 text-center">
            <a href="{{ route('home') }}" class="text-xs font-medium text-slate-400 hover:text-white">
                &larr; Return to Customer Storefront
            </a>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.21.0/dist/jquery.validate.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('form').forEach(function (form) {
                form.setAttribute('novalidate', 'novalidate');
            });

            document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const targetId = button.getAttribute('data-toggle-password');
                    const input = document.getElementById(targetId);
                    if (!input) return;

                    const isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';

                    const eyeOpen = button.querySelector('[data-eye-open]');
                    const eyeClosed = button.querySelector('[data-eye-closed]');
                    if (eyeOpen && eyeClosed) {
                        eyeOpen.classList.toggle('hidden', isPassword);
                        eyeClosed.classList.toggle('hidden', !isPassword);
                    }
                });
            });

            if (window.jQuery && $.validator) {
                $('form').validate({
                    errorElement: 'p',
                    errorClass: 'mt-1 text-xs font-semibold text-red-600 jq-validation-error',
                    errorPlacement: function (error, element) {
                        if (element.parent().hasClass('relative')) {
                            error.insertAfter(element.parent());
                        } else {
                            error.insertAfter(element);
                        }
                    },
                    highlight: function (element) {
                        $(element).removeClass('border-gray-300').addClass('border-red-500 bg-red-50/10');
                    },
                    unhighlight: function (element) {
                        $(element).removeClass('border-red-500 bg-red-50/10').addClass('border-gray-300');
                    },
                    rules: {
                        email: { required: true, email: true },
                        password: { required: true }
                    },
                    messages: {
                        email: { required: 'Please enter your admin email address.', email: 'Please enter a valid email address.' },
                        password: { required: 'Please enter your password.' }
                    }
                });
            }
        });
    </script>
</body>
</html>

