@extends('employee.layouts.app')
@section('title','Attendance Correction')
@section('content')

<div class="app-header">
    <div class="app-name" style="font-size:20px;">Attendance Correction</div>
    <div class="app-meta">Module 4 — fix a missed or incorrect punch</div>
</div>

<div class="section">
    <div class="app-card">
        <div class="app-card-header"><div class="app-card-title"><i class="fas fa-user-edit" style="color:var(--serious-c);"></i> New Correction Request</div></div>
        <div class="app-card-body">
            <form action="{{ route('employee.corrections.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($errors->any())<div class="app-alert error" style="margin-bottom:16px;">{{ $errors->first() }}</div>@endif

                <div class="form-field">
                    <label class="app-label">Date to Correct</label>
                    <input type="date" name="attendance_date" class="app-input" max="{{ now()->toDateString() }}" required>
                </div>

                <div class="form-field">
                    <label class="app-label">Reason Type *</label>
                    {{-- No default: the employee must pick a reason before the times unlock. --}}
                    <select name="correction_type" id="corrType" class="app-input" required onchange="corrSyncTimes()">
                        <option value="" disabled {{ old('correction_type') ? '' : 'selected' }}>— Select reason type —</option>
                        <option value="missed_punch">Missed Punch</option>
                        <option value="wrong_check_in">Wrong Check-In</option>
                        <option value="wrong_check_out">Wrong Check-Out</option>
                        <option value="forgot_attendance">Forgot Attendance</option>
                        <!-- <option value="biometric_failure">Biometric Failure</option> -->
                        <!-- <option value="network_failure">Network Failure</option> -->
                    </select>

                </div>

                @php $locked = old('correction_type') ? '' : 'disabled'; @endphp
                <div id="corrTimeHint" style="font-size:12px;color:var(--muted);margin:-4px 0 6px;{{ $locked ? '' : 'display:none;' }}">
                    <i class="fas fa-circle-info"></i> Select a reason type first to enter the times.
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-field" id="corrInWrap"><label class="app-label">Correct Check-In *</label>
                        <input type="time" name="requested_check_in" class="app-input corr-time" value="{{ old('requested_check_in') }}" required {{ $locked }}></div>
                    <div class="form-field" id="corrOutWrap"><label class="app-label">Correct Check-Out *</label>
                        <input type="time" name="requested_check_out" class="app-input corr-time" value="{{ old('requested_check_out') }}" required {{ $locked }}
                               oninput="this.setCustomValidity('')"
                               onblur="var f=this.form.requested_check_in, i=f.disabled ? '' : f.value; this.setCustomValidity(i && this.value && this.value<=i ? 'Check-out must be after check-in (evening = PM)' : '')"></div>
                </div>
                <script>
                // Reason decides which time is needed: Wrong Check-In → only in,
                // Wrong Check-Out → only out, anything else → both. Hidden fields are
                // disabled so they are neither required nor submitted.
                function corrSyncTimes() {
                    var t = document.getElementById('corrType').value;
                    var show = { in: t && t !== 'wrong_check_out', out: t && t !== 'wrong_check_in' };
                    ['in', 'out'].forEach(function (k) {
                        var wrap = document.getElementById(k === 'in' ? 'corrInWrap' : 'corrOutWrap');
                        wrap.style.display = !t || show[k] ? '' : 'none';
                        wrap.querySelector('input').disabled = !show[k];
                    });
                    var grid = document.getElementById('corrInWrap').parentNode;
                    grid.style.gridTemplateColumns = (t && (!show.in || !show.out)) ? '1fr' : '1fr 1fr';
                    document.getElementById('corrTimeHint').style.display = t ? 'none' : '';
                }
                @if(old('correction_type'))document.getElementById('corrType').value = @json(old('correction_type'));@endif
                corrSyncTimes();
                </script>

                <div class="form-field">
                    <label class="app-label">Reason</label>
                    <textarea name="reason" class="app-input app-textarea" placeholder="Explain what happened..." required></textarea>
                </div>

                <div class="form-field">
                    <label class="app-label">Remarks <span style="text-transform:none;color:var(--muted);font-weight:600;">(optional)</span></label>
                    <input type="text" name="remarks" class="app-input" placeholder="Any additional context">
                </div>

                <div class="form-field">
                    <label class="app-label">Supporting Attachment</label>
                    <input type="file" name="attachment" class="app-input" accept="image/*,.pdf">
                    <div style="font-size:11.5px;color:var(--muted);margin-top:5px;">Meeting photo, client email, travel ticket, medical proof. Max 5MB.</div>
                </div>

                <button type="submit" class="app-btn btn-blue"><i class="fas fa-paper-plane"></i> Submit for Approval</button>
            </form>
        </div>
    </div>

    <div class="section-title">My Correction Requests</div>
    <div class="app-card">
        @forelse($corrections as $c)
        <div style="padding:14px 16px;border-bottom:1px solid var(--surface-2);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px;">
                <div>
                    <div style="font-weight:800;font-size:14px;">{{ ucwords(str_replace('_',' ',$c->correction_type)) }}</div>
                    <div style="font-size:12.5px;color:var(--muted);margin-top:2px;">
                        {{ $c->attendance_date->format('d M Y') }}
                        @if($c->requested_check_in) &middot; In {{ \Carbon\Carbon::parse($c->requested_check_in)->format('h:i A') }} @endif
                        @if($c->requested_check_out) &middot; Out {{ \Carbon\Carbon::parse($c->requested_check_out)->format('h:i A') }} @endif
                    </div>
                </div>
                <span class="chip chip-{{ $c->status=='approved' ? 'green' : ($c->status=='rejected' ? 'red' : 'yellow') }}" style="font-size:11px;">{{ $c->statusLabel() }}</span>
            </div>
            <div style="font-size:12.5px;color:var(--muted);background:var(--surface-2);border-radius:8px;padding:8px 10px;">{{ $c->reason }}</div>
            <div style="display:flex;gap:10px;align-items:center;margin-top:6px;">
                @if($c->attachment_path)
                <a href="{{ asset('storage/'.$c->attachment_path) }}" target="_blank" style="font-size:11.5px;font-weight:700;color:var(--brand);text-decoration:none;"><i class="fas fa-paperclip"></i> Attachment</a>
                @endif
                @if($c->synced_to_payroll)
                <span style="font-size:11px;color:var(--good-c);font-weight:700;"><i class="fas fa-check-double"></i> Synced to payroll</span>
                @endif
            </div>
        </div>
        @empty
        <div style="padding:32px;text-align:center;color:var(--muted);">
            <i class="fas fa-user-edit" style="font-size:34px;display:block;margin-bottom:8px;opacity:.25;"></i>No correction requests yet.
        </div>
        @endforelse
    </div>
    @if($corrections->hasPages())<div style="padding:12px 0;">{{ $corrections->links() }}</div>@endif
</div>
@endsection
