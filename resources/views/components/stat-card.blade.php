@props([
    'total',
    'label',
    'today',
    'todayLabel',
    'color' => 'red',
])

<div class="card card-sm">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-auto">
                <span class="bg-{{ $color }} text-white avatar avatar-square">
                    {{ $icon }}
                </span>
            </div>
            <div class="col">
                <div class="fw-medium">{{ $total }} {{ $label }}</div>
                <div class="text-secondary">{{ $today }} {{ $todayLabel }}</div>
            </div>
        </div>
    </div>
</div>
