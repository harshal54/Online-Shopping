<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('meta_title', config('app.name', 'ShoeStore').' — Premium Shoes & Slippers')</title>
    <meta name="description" content="@yield('meta_description', 'Shop premium men, women, and kids shoes, running shoes, slippers, and sandals at ShoeStore.')">
    <link rel="canonical" href="@yield('canonical_url', url()->current())">

    <!-- Open Graph Metadata -->
    <meta property="og:title" content="@yield('meta_title', config('app.name', 'ShoeStore').' — Premium Shoes & Slippers')">
    <meta property="og:description" content="@yield('meta_description', 'Shop premium men, women, and kids shoes, running shoes, slippers, and sandals at ShoeStore.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:image" content="@yield('og_image', 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=80')">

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
<body class="min-h-screen flex flex-col bg-gray-50 text-gray-900 antialiased selection:bg-primary selection:text-white">
    <!-- Storefront Header -->
    <x-header />

    <!-- Flash Alerts (Toastr) -->
    <x-alerts />

    <!-- Main Page Content -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Storefront Footer -->
    <x-footer />

    <!-- jQuery, jQuery Validation & Toastr via CDN -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.21.0/dist/jquery.validate.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <!-- Global Storefront JavaScript & jQuery Validation -->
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
                $.validator.addMethod('indianPhone', function (value, element) {
                    return this.optional(element) || /^[0-9]{10,11}$/.test(value);
                }, 'Phone number must be at least 10 and not more than 11 digits (Indian number format).');

                $.validator.setDefaults({
                    errorElement: 'p',
                    errorClass: 'mt-1 text-xs font-semibold text-red-600 jq-validation-error',
                    ignore: ':hidden',
                    errorPlacement: function (error, element) {
                        const container = element.closest('[data-field-group]').length
                            ? element.closest('[data-field-group]')
                            : element.closest('div');
                        if (container.length) {
                            container.find('p.text-red-600:not(.jq-validation-error)').remove();
                        }
                        if (element.parent().hasClass('relative')) {
                            error.insertAfter(element.parent());
                        } else {
                            error.insertAfter(element);
                        }
                    },
                    highlight: function (element) {
                        const $el = $(element);
                        $el.removeClass('border-gray-300').addClass('border-red-500 bg-red-50/10');
                    },
                    unhighlight: function (element) {
                        const $el = $(element);
                        $el.removeClass('border-red-500 bg-red-50/10').addClass('border-gray-300');
                    }
                });

                // 1. Saved Address Form
                $('form[action*="/account/addresses"]').not('[method="DELETE"]').each(function () {
                    const $form = $(this);
                    if ($form.find('input[name="full_name"]').length) {
                        $form.validate({
                            rules: {
                                full_name: { required: true, maxlength: 255 },
                                phone: { required: true, digits: true, minlength: 10, maxlength: 11, indianPhone: true },
                                address: { required: true, maxlength: 1000 },
                                city: { required: true, maxlength: 120 },
                                state: { required: true, maxlength: 120 },
                                pincode: { required: true, maxlength: 20 }
                            },
                            messages: {
                                full_name: { required: 'Please enter the recipient full name.' },
                                phone: {
                                    required: 'Please enter a contact phone number.',
                                    digits: 'Phone number must contain only digits (0-9).',
                                    minlength: 'Phone number must be at least 10 and not more than 11 digits (Indian number format).',
                                    maxlength: 'Phone number must be at least 10 and not more than 11 digits (Indian number format).'
                                },
                                address: { required: 'Please enter your street address and landmark.' },
                                city: { required: 'Please enter your city.' },
                                state: { required: 'Please enter your state.' },
                                pincode: { required: 'Please enter your postal / PIN code.' }
                            }
                        });
                    }
                });

                // 2. Checkout Shipping Form
                if ($('#checkout-form').length) {
                    $('#checkout-form').validate({
                        rules: {
                            shipping_name: { required: true, maxlength: 255 },
                            shipping_phone: { required: true, digits: true, minlength: 10, maxlength: 11, indianPhone: true },
                            shipping_email: { email: true, maxlength: 255 },
                            shipping_address: { required: true, maxlength: 1000 },
                            shipping_city: { required: true, maxlength: 120 },
                            shipping_state: { required: true, maxlength: 120 },
                            shipping_pincode: { required: true, maxlength: 20 }
                        },
                        messages: {
                            shipping_name: { required: 'Please enter the recipient full name.' },
                            shipping_phone: {
                                required: 'Please enter a contact phone number for delivery.',
                                digits: 'Phone number must contain only digits (0-9).',
                                minlength: 'Phone number must be at least 10 and not more than 11 digits (Indian number format).',
                                maxlength: 'Phone number must be at least 10 and not more than 11 digits (Indian number format).'
                            },
                            shipping_email: { email: 'Please enter a valid email address.' },
                            shipping_address: { required: 'Please enter your street address and landmark.' },
                            shipping_city: { required: 'Please enter your city.' },
                            shipping_state: { required: 'Please enter your state.' },
                            shipping_pincode: { required: 'Please enter your postal / PIN code.' }
                        }
                    });
                }

                // 3. Customer Registration Form
                $('form[action$="/register"]').validate({
                    rules: {
                        name: { required: true, maxlength: 255 },
                        email: { required: true, email: true, maxlength: 255 },
                        phone: { required: true, digits: true, minlength: 10, maxlength: 11, indianPhone: true },
                        password: { required: true, minlength: 8 },
                        password_confirmation: { required: true, equalTo: '#password' }
                    },
                    messages: {
                        name: { required: 'Please enter your full name.' },
                        email: { required: 'Please enter your email address.', email: 'Please enter a valid email address.' },
                        phone: {
                            required: 'Please enter your phone number.',
                            digits: 'Phone number must contain only digits (0-9).',
                            minlength: 'Phone number must be at least 10 and not more than 11 digits (Indian number format).',
                            maxlength: 'Phone number must be at least 10 and not more than 11 digits (Indian number format).'
                        },
                        password: { required: 'Please enter a password.', minlength: 'Password must be at least 8 characters.' },
                        password_confirmation: { required: 'Please confirm your password.', equalTo: 'Password confirmation does not match.' }
                    }
                });

                // 4. Login Forms
                $('form[action$="/login"]').validate({
                    rules: {
                        email: { required: true, email: true },
                        password: { required: true }
                    },
                    messages: {
                        email: { required: 'Please enter your email address.', email: 'Please enter a valid email address.' },
                        password: { required: 'Please enter your password.' }
                    }
                });

                // 5. Profile Update Form
                $('form[action*="/account/profile"]').validate({
                    rules: {
                        name: { required: true, maxlength: 255 },
                        email: { required: true, email: true, maxlength: 255 },
                        phone: { digits: true, minlength: 10, maxlength: 11, indianPhone: true }
                    },
                    messages: {
                        name: { required: 'Please enter your full name.' },
                        email: { required: 'Please enter your email address.', email: 'Please enter a valid email address.' },
                        phone: {
                            digits: 'Phone number must contain only digits (0-9).',
                            minlength: 'Phone number must be at least 10 and not more than 11 digits (Indian number format).',
                            maxlength: 'Phone number must be at least 10 and not more than 11 digits (Indian number format).'
                        }
                    }
                });

                // 6. Password Change Form
                $('form[action*="/account/password"]').validate({
                    rules: {
                        current_password: { required: true },
                        password: { required: true, minlength: 8 },
                        password_confirmation: { required: true, equalTo: '#password' }
                    },
                    messages: {
                        current_password: { required: 'Please enter your current password.' },
                        password: { required: 'Please enter a new password.', minlength: 'New password must be at least 8 characters.' },
                        password_confirmation: { required: 'Please confirm your new password.', equalTo: 'Password confirmation does not match.' }
                    }
                });
            }

            const mobileToggle = document.getElementById('mobile-menu-toggle');
            const mobilePanel = document.getElementById('mobile-menu-panel');
            if (mobileToggle && mobilePanel) {
                mobileToggle.addEventListener('click', function () {
                    mobilePanel.classList.toggle('hidden');
                });
            }

            const userMenuBtn = document.getElementById('user-menu-button');
            const userMenuDropdown = document.getElementById('user-dropdown-menu');
            const userMenuWrapper = document.getElementById('user-dropdown-wrapper');
            if (userMenuBtn && userMenuDropdown) {
                userMenuBtn.addEventListener('click', function (event) {
                    event.stopPropagation();
                    userMenuDropdown.classList.toggle('hidden');
                });

                document.addEventListener('click', function (event) {
                    if (userMenuWrapper && !userMenuWrapper.contains(event.target)) {
                        userMenuDropdown.classList.add('hidden');
                    }
                });
            }

            if (typeof toastr !== 'undefined') {
                toastr.options = {
                    closeButton: true,
                    newestOnTop: true,
                    progressBar: true,
                    positionClass: 'toast-top-right',
                    preventDuplicates: true,
                    timeOut: '4500',
                    extendedTimeOut: '1500'
                };
            }

            // AJAX Wishlist Toggle
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            document.querySelectorAll('[data-wishlist-form]').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    const btn = form.querySelector('[data-wishlist-btn]');
                    const svg = btn ? btn.querySelector('svg') : null;

                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (data && data.success && btn && svg) {
                            if (data.wishlisted) {
                                btn.classList.add('text-primary');
                                btn.classList.remove('text-gray-400');
                                svg.setAttribute('fill', 'currentColor');
                                if (typeof toastr !== 'undefined' && data.message) {
                                    toastr.success(data.message, 'Wishlist');
                                }
                            } else {
                                btn.classList.remove('text-primary');
                                btn.classList.add('text-gray-400');
                                svg.setAttribute('fill', 'none');
                                if (typeof toastr !== 'undefined' && data.message) {
                                    toastr.info(data.message, 'Wishlist');
                                }
                            }
                        }
                    })
                    .catch(function () {
                        form.submit();
                    });
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
