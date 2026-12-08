@props([
    'employees',
    'name' => 'employee',
    'selected' => null,
    'placeholder' => 'Search employee…',
    'width' => '240px',
    'allLabel' => 'All employees',
    'autosubmit' => true,
])
@php
    $sel = $selected ? $employees->firstWhere('id', (int) $selected) : null;
@endphp
<div class="combo" style="position:relative;width:{{ $width }};" @unless($autosubmit) data-no-submit="1" @endunless>
    <input type="hidden" name="{{ $name }}" value="{{ $selected }}">
    <input type="text" class="form-control combo-input" autocomplete="off" placeholder="{{ $placeholder }}"
           value="{{ $sel ? ($sel->user->name ?? $sel->employee_id) . ' (' . $sel->employee_id . ')' : '' }}">
    <div class="combo-panel" hidden>
        <div class="combo-opt" data-value="" data-label="">{{ $allLabel }}</div>
        @foreach($employees as $emp)
        <div class="combo-opt" data-value="{{ $emp->id }}" data-label="{{ ($emp->user->name ?? $emp->employee_id) }} ({{ $emp->employee_id }})">{{ ($emp->user->name ?? $emp->employee_id) }} ({{ $emp->employee_id }})</div>
        @endforeach
    </div>
</div>
