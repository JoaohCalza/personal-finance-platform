@if (session('success'))
    <div data-swal-toast data-icon="success" class="hidden" role="status">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div data-swal-toast data-icon="error" class="hidden" role="alert">{{ session('error') }}</div>
@endif
