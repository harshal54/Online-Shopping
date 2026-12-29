@if (session('success') || session('status') || session('info') || session('error') || session('warning'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof toastr === 'undefined') {
                return;
            }

            toastr.options = {
                closeButton: true,
                debug: false,
                newestOnTop: true,
                progressBar: true,
                positionClass: 'toast-top-right',
                preventDuplicates: true,
                onclick: null,
                showDuration: '300',
                hideDuration: '400',
                timeOut: '4500',
                extendedTimeOut: '1500',
                showEasing: 'swing',
                hideEasing: 'linear',
                showMethod: 'fadeIn',
                hideMethod: 'fadeOut'
            };

            @if (session('success'))
                toastr.success({{ Js::from(session('success')) }}, 'Success');
            @endif

            @if (session('status'))
                toastr.info({{ Js::from(session('status')) }}, 'Notice');
            @endif

            @if (session('info'))
                toastr.info({{ Js::from(session('info')) }}, 'Info');
            @endif

            @if (session('error'))
                toastr.error({{ Js::from(session('error')) }}, 'Error');
            @endif

            @if (session('warning'))
                toastr.warning({{ Js::from(session('warning')) }}, 'Warning');
            @endif
        });
    </script>
@endif
