@extends('employee.layouts.app')
@section('title','More')
@section('content')

<div class="app-header">
    <div class="app-name" style="font-size:20px;">Requests</div>
    <div class="app-meta">Work from home, on-duty and attendance corrections</div>
</div>

<div class="section">
    <div class="app-card">
        <a href="{{ route('employee.leaves') }}" class="list-item" style="text-decoration:none;color:inherit;">
            <div class="list-icon" style="background:var(--brand-t);color:var(--brand);"><i class="fas fa-file-alt"></i></div>
            <div class="list-meta"><div class="list-title">Leave Request</div><div class="list-sub">Apply for casual, sick, earned leave &amp; more</div></div>
            <i class="fas fa-chevron-right" style="color:var(--muted);font-size:13px;"></i>
        </a>
        <a href="{{ route('employee.wfh') }}" class="list-item" style="text-decoration:none;color:inherit;">
            <div class="list-icon" style="background:var(--teal-t);color:var(--teal-c);"><i class="fas fa-house-laptop"></i></div>
            <div class="list-meta"><div class="list-title">Work From Home</div><div class="list-sub">Full day, half day, temporary or permanent</div></div>
            <i class="fas fa-chevron-right" style="color:var(--muted);font-size:13px;"></i>
        </a>
        <a href="{{ route('employee.od') }}" class="list-item" style="text-decoration:none;color:inherit;">
            <div class="list-icon" style="background:var(--violet-t);color:var(--violet-c);"><i class="fas fa-briefcase"></i></div>
            <div class="list-meta"><div class="list-title">On Duty</div><div class="list-sub">Client visit, travel, training, conference</div></div>
            <i class="fas fa-chevron-right" style="color:var(--muted);font-size:13px;"></i>
        </a>
        <a href="{{ route('employee.corrections') }}" class="list-item" style="text-decoration:none;color:inherit;">
            <div class="list-icon" style="background:var(--serious-t);color:var(--serious-c);"><i class="fas fa-user-edit"></i></div>
            <div class="list-meta"><div class="list-title">Attendance Correction</div><div class="list-sub">Missed punch, wrong time, biometric failure</div></div>
            <i class="fas fa-chevron-right" style="color:var(--muted);font-size:13px;"></i>
        </a>
        <a href="{{ route('employee.general-requests') }}" class="list-item" style="text-decoration:none;color:inherit;">
            <div class="list-icon" style="background:var(--brand-t);color:var(--brand);"><i class="fas fa-clipboard-list"></i></div>
            <div class="list-meta"><div class="list-title">General Request</div><div class="list-sub">Payroll, documents, policy query, grievance &amp; more</div></div>
            <i class="fas fa-chevron-right" style="color:var(--muted);font-size:13px;"></i>
        </a>
    </div>

    @if(in_array(auth()->user()->role, ['manager','hr','admin']))
    <div class="section-title" style="margin-top:8px;">Back Office</div>
    <div class="app-card">
        <a href="{{ route(auth()->user()->homeRoute()) }}" class="list-item" style="text-decoration:none;color:inherit;">
            <div class="list-icon" style="background:var(--surface-2);color:var(--text-primary);"><i class="fas fa-th-large"></i></div>
            <div class="list-meta"><div class="list-title">{{ ucfirst(auth()->user()->role) }} Dashboard</div><div class="list-sub">Approvals, reports and team overview</div></div>
            <i class="fas fa-chevron-right" style="color:var(--muted);font-size:13px;"></i>
        </a>
    </div>
    @endif

    {{-- Hidden automatically by shared/pwa-install once the app is installed. --}}
    <div class="section-title" style="margin-top:8px;">App</div>
    <div class="app-card">
        <a href="#" data-pwa-install class="list-item" style="text-decoration:none;color:inherit;">
            <div class="list-icon" style="background:var(--brand-t);color:var(--brand);"><i class="fas fa-mobile-screen-button"></i></div>
            <div class="list-meta"><div class="list-title">Install App</div><div class="list-sub">Add Skyper to your home screen</div></div>
            <i class="fas fa-chevron-right" style="color:var(--muted);font-size:13px;"></i>
        </a>
    </div>
</div>
@endsection
