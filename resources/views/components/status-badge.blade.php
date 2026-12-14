@props(['status' => 'netral'])

@php
    $isTerlambat = $status === 'terlambat';
    $isDemo = $status === 'demo';
    $kelas = $isDemo ? 'status-badge-demo' : ($isTerlambat ? 'status-badge-late' : 'status-badge-safe');
@endphp

<span {{ $attributes->merge(['class' => 'status-badge '.$kelas]) }}>
    <i class="bi {{ $isDemo ? 'bi-info-circle-fill' : ($isTerlambat ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill') }}"></i>
    @if ($isDemo)
        DEMO
    @else
        {{ $isTerlambat ? 'Terlambat' : 'Tidak Terlambat' }}
    @endif
</span>
