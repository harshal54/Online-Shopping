<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'ShoeStore') }} Admin</title>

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
<body class="min-h-screen bg-slate-100 text-gray-900 antialiased">
    <div class="flex min-h-screen">
        <!-- Mobile Backdrop -->
        <div id="admin-sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-900/50 lg:hidden"></div>

        <!-- Dark Admin Sidebar -->
        <x-admin-sidebar />

        <!-- Main Content Area -->
        <div class="flex flex-1 flex-col min-w-0">
            <x-admin-header :title=" trim($__env->yieldContent('title', 'Dashboard')) " />

            <x-alerts />

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- jQuery, jQuery Validation & Toastr via CDN -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.21.0/dist/jquery.validate.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <!-- Admin JavaScript & jQuery Validation -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('form').forEach(function (form) {
                form.setAttribute('novalidate', 'novalidate');
            });

            if (window.jQuery && $.validator) {
                $.validator.setDefaults({
                    errorElement: 'p',
                    errorClass: 'mt-1 text-xs font-semibold text-red-600 jq-validation-error',
                    ignore: ':hidden',
                    errorPlacement: function (error, element) {
                        const container = element.closest('div');
                        if (container.length) {
                            container.find('p.text-red-600:not(.jq-validation-error)').remove();
                        }
                        error.insertAfter(element);
                    },
                    highlight: function (element) {
                        $(element).removeClass('border-gray-300').addClass('border-red-500 bg-red-50/10');
                    },
                    unhighlight: function (element) {
                        $(element).removeClass('border-red-500 bg-red-50/10').addClass('border-gray-300');
                    }
                });

                // Admin Product Create / Update Form
                $('form[action*="/admin/products"]').not('[data-confirm]').each(function () {
                    const $form = $(this);
                    if ($form.find('input[name="sku"]').length) {
                        $form.validate({
                            rules: {
                                name: { required: true, maxlength: 255 },
                                category_id: { required: true },
                                sku: { required: true, maxlength: 100 },
                                price: { required: true, number: true, min: 0 },
                                sale_price: { number: true, min: 0 }
                            },
                            messages: {
                                name: { required: 'Please enter the product name.' },
                                category_id: { required: 'Please select a product category.' },
                                sku: { required: 'Please enter a unique SKU.' },
                                price: { required: 'Please enter the regular price.', min: 'Price cannot be negative.' }
                            }
                        });
                    }
                });

                // Admin Delivery Settings Form
                $('form[action*="/admin/settings/delivery"]').validate({
                    rules: {
                        delivery_charge: { required: true, number: true, min: 0, max: 5000 },
                        free_shipping_threshold: { required: true, number: true, min: 0, max: 100000 },
                        cod_charge: { required: true, number: true, min: 0, max: 2000 },
                        admin_order_email: { email: true, maxlength: 255 }
                    },
                    messages: {
                        delivery_charge: { required: 'Please enter the standard delivery charge.' },
                        free_shipping_threshold: { required: 'Please enter the free delivery minimum order amount.' },
                        cod_charge: { required: 'Please enter the extra COD handling fee.' },
                        admin_order_email: { email: 'Please enter a valid admin notification email address.' }
                    }
                });
            }

            const sidebar = document.getElementById('admin-sidebar');
            const openBtn = document.getElementById('admin-sidebar-open');
            const closeBtn = document.getElementById('admin-sidebar-close');
            const backdrop = document.getElementById('admin-sidebar-backdrop');

            function openSidebar() {
                if (sidebar && backdrop) {
                    sidebar.classList.remove('-translate-x-full');
                    backdrop.classList.remove('hidden');
                }
            }

            function closeSidebar() {
                if (sidebar && backdrop) {
                    sidebar.classList.add('-translate-x-full');
                    backdrop.classList.add('hidden');
                }
            }

            if (openBtn) {
                openBtn.addEventListener('click', openSidebar);
            }
            if (closeBtn) {
                closeBtn.addEventListener('click', closeSidebar);
            }
            if (backdrop) {
                backdrop.addEventListener('click', closeSidebar);
            }

            document.querySelectorAll('[data-dismiss-alert]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const alertBox = button.closest('[data-flash-alert]');
                    if (alertBox) {
                        alertBox.remove();
                    }
                });
            });

            document.querySelectorAll('[data-confirm]').forEach(function (element) {
                element.addEventListener('submit', function (event) {
                    const message = element.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
                    if (!window.confirm(message)) {
                        event.preventDefault();
                    }
                });
            });

            const notifBtn = document.getElementById('admin-notification-btn');
            const notifDropdown = document.getElementById('admin-notification-dropdown');
            const notifWrapper = document.getElementById('admin-notification-wrapper');

            if (notifBtn && notifDropdown) {
                notifBtn.addEventListener('click', function (event) {
                    event.stopPropagation();
                    notifDropdown.classList.toggle('hidden');
                });

                document.addEventListener('click', function (event) {
                    if (notifWrapper && !notifWrapper.contains(event.target)) {
                        notifDropdown.classList.add('hidden');
                    }
                });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>

