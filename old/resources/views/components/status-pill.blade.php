@props(['status', 'type' => 'asset'])
@php
    $model = $type === 'general' ? \App\Models\GeneralRequest::class : \App\Models\AssetRequest::class;
    $hex   = $model::colorFor($status);
    $label = $model::labelFor($status);
@endphp
<span style="display:inline-block;padding:3px 11px;border-radius:12px;font-size:11px;font-weight:700;white-space:nowrap;background:{{ $hex }}22;color:{{ $hex }};border:1px solid {{ $hex }}55;">{{ $label }}</span>
