@php
    $flashes = [];
    if (session()->has('toast')) {
        $flashes[] = session('toast');
    }
    if (session()->has('toasts') && is_array(session('toasts'))) {
        $flashes = array_merge($flashes, session('toasts'));
    }
    if (session()->has('flash') && is_array(session('flash'))) {
        $flashes = array_merge($flashes, session('flash'));
    }
@endphp
<div class="toast-container position-fixed top-0 end-0 p-3 vt-toast-layer">
    @foreach ($flashes as $f)
        @php
            $icon = match ($f['type'] ?? 'info') {
                'success' => 'bi-check-circle-fill text-success',
                'danger' => 'bi-x-octagon-fill text-danger',
                'warning' => 'bi-exclamation-triangle-fill text-warning',
                default => 'bi-info-circle-fill vt-text-accent',
            };
        @endphp
        <div class="toast vt-toast" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="5000">
            <div class="d-flex align-items-start p-3 gap-2">
                <i class="bi {{ $icon }} fs-5" aria-hidden="true"></i>
                <div class="flex-grow-1 small fw-medium">{{ $f['message'] }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Tutup notifikasi"></button>
            </div>
        </div>
    @endforeach
</div>
