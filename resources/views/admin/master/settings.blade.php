@extends('admin.layouts.app')
@section('title','Settings')
@section('content')
<p style="font-size:13px;color:var(--text-secondary);margin-bottom:18px;">
    Global attendance settings. These apply to every employee.
</p>

@php $faceCapture = (bool) ($setting->config['face_capture'] ?? true); @endphp

<div style="display:grid;grid-template-columns:1fr;gap:16px;max-width:620px;">
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-camera"></i> Face Capture on Punch</span>
        {!! $faceCapture ? '<span class="badge badge-active">On</span>' : '<span class="badge badge-inactive">Off</span>' !!}
    </div>
    <div class="card-body">
        <p style="font-size:12px;color:var(--muted);margin-bottom:12px;">
            When <strong>On</strong>, the mobile app opens the camera and takes a photo each time an employee
            checks in or out. When <strong>Off</strong>, no camera is used — employees punch with location only.
        </p>
        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf
            <input type="hidden" name="face_capture" value="0">
            <label class="checkbox-label d-inline" style="margin:10px 0px;">
                <input type="checkbox" name="face_capture" value="1" @checked($faceCapture)> Take a face photo on punch
            </label>
            <div>
                <button class="btn btn-primary btn-sm" type="submit"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
