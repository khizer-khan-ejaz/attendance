@extends('admin.layouts.app')
@section('title','Reports')
@section('content')
@php $role = auth()->user()->role; @endphp
<div class="card">
    <div class="card-header"><span class="card-title">Module 15 — Reports</span></div>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;">
            @php
                $links = [
                    ['route' => "$role.reports.attendance", 'icon' => 'fa-calendar-check', 'label' => 'Attendance Summary'],
                    ['route' => "$role.reports.late", 'icon' => 'fa-user-clock', 'label' => 'Late Arrival Report'],
                    ['route' => "$role.reports.early", 'icon' => 'fa-door-open', 'label' => 'Early Exit Report'],
                    ['route' => "$role.reports.missed", 'icon' => 'fa-exclamation-triangle', 'label' => 'Missed Punch Report'],
                    ['route' => "$role.reports.leave", 'icon' => 'fa-file-alt', 'label' => 'Leave Register'],
                    ['route' => "$role.reports.wfh", 'icon' => 'fa-house-laptop', 'label' => 'WFH Report'],
                    ['route' => "$role.reports.overtime", 'icon' => 'fa-hourglass-half', 'label' => 'Overtime Report'],
                    ['route' => "$role.reports.biometric", 'icon' => 'fa-fingerprint', 'label' => 'Biometric Punch Report'],
                ];
                if (in_array($role, ['hr','admin'])) {
                    $links[] = ['route' => "$role.reports.corrections", 'icon' => 'fa-user-edit', 'label' => 'Correction Requests'];
                    $links[] = ['route' => "$role.reports.leave-balance", 'icon' => 'fa-balance-scale', 'label' => 'Leave Balance'];
                    $links[] = ['route' => "$role.reports.exceptions", 'icon' => 'fa-triangle-exclamation', 'label' => 'Exception Report'];
                    $links[] = ['route' => "$role.reports.assets", 'icon' => 'fa-box', 'label' => 'Asset Report (Employee-wise)'];
                }
                if ($role === 'hr') {
                    $links[] = ['route' => 'hr.reports.payroll', 'icon' => 'fa-money-check-alt', 'label' => 'Payroll Attendance'];
                }
                if (in_array($role, ['hr','admin'])) {
                    $links[] = ['route' => 'admin.reports.audit', 'icon' => 'fa-history', 'label' => 'Audit Trail'];
                }
            @endphp
            @foreach($links as $link)
                @if(\Illuminate\Support\Facades\Route::has($link['route']))
                <a href="{{ route($link['route']) }}" style="text-decoration:none;color:inherit;display:block;height:100%;">
                    <div class="card" style="padding:18px;display:flex;align-items:center;gap:12px;height:100%;text-align:left;">
                        <div class="stat-icon" style="background:var(--brand-t);color:var(--brand);flex:0 0 auto;"><i class="fas {{ $link['icon'] }}"></i></div>
                        <div style="font-weight:600;font-size:13.5px;flex:1;min-width:0;text-align:left;">{{ $link['label'] }}</div>
                    </div>
                </a>
                @endif
            @endforeach
        </div>
    </div>
</div>
@endsection
