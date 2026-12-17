@props([
    'label' => '',
    'value' => '0',
    'note'  => null,
    'highlight' => false,
])

<div class="stat-card {{ $highlight ? 'stat-card-highlight' : '' }}">
    <div class="stat-label">{{ $label }}</div>
    <div class="stat-value">{{ $value }}</div>
    @if($note)
        <div class="stat-note">{{ $note }}</div>
    @endif
</div>
