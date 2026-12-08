@extends('employee.layouts.app')
@section('title','Leave')

@section('content')

<!-- HEADER -->
<div class="app-header">
    <div class="app-name" style="font-size:20px;">Leave Management</div>
    <div class="app-meta">Apply and track your leave requests</div>
</div>

@if($balances->count())
<div class="cal-strip" style="padding:16px 16px 0;">
    @foreach($balances as $b)
    <div style="flex-shrink:0;min-width:88px;background:#fff;border-radius:12px;padding:10px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.05);">
        <div style="font-size:18px;font-weight:800;color:var(--brand);">{{ $b->available }}</div>
        <div style="font-size:10px;color:var(--muted);font-weight:700;margin-top:2px;">{{ $b->leaveType->code }}</div>
    </div>
    @endforeach
</div>
@endif

<!-- TAB BAR -->
<div style="background:#fff;border-bottom:1px solid var(--border);display:flex;">
    <button id="tab-apply" onclick="switchTab('apply')" style="flex:1;padding:14px;border:none;background:none;font-family:inherit;font-size:13.5px;font-weight:800;color:var(--brand);border-bottom:3px solid var(--brand);cursor:pointer;">
        <i class="fas fa-plus-circle"></i> Apply Leave
    </button>
    <button id="tab-history" onclick="switchTab('history')" style="flex:1;padding:14px;border:none;background:none;font-family:inherit;font-size:13.5px;font-weight:800;color:var(--muted);border-bottom:3px solid transparent;cursor:pointer;">
        <i class="fas fa-history"></i> History
    </button>
</div>

<!-- APPLY TAB -->
<div id="panel-apply" class="section">
    <div class="app-card">
        <div class="app-card-body">
            <form action="{{ route('employee.leaves.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($errors->any())
                <div class="app-alert error" style="margin-bottom:16px;">{{ $errors->first() }}</div>
                @endif

                <div class="form-field">
                    <label class="app-label">Leave Type</label>
                    <select name="leave_type_id" class="app-input" required>
                        <option value="">Select type...</option>
                        @foreach($leaveTypes as $lt)
                        <option value="{{ $lt->id }}" @selected(old('leave_type_id')==$lt->id)>{{ $lt->name }}@if(!$lt->is_paid) (Unpaid)@endif</option>
                        @endforeach
                    </select>
                    @if($leaveTypes->isEmpty())
                    <div style="font-size:11.5px;color:var(--critical-c);margin-top:5px;">No leave types configured yet — ask your Admin to set up the leave policy.</div>
                    @endif
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                    <div class="form-field" style="margin-bottom:0;">
                        <label class="app-label">From Date</label>
                        <input type="date" name="from_date" class="app-input" value="{{ old('from_date') }}" min="{{ now()->subMonth()->startOfMonth()->toDateString() }}" required onchange="calcDays()">
                    </div>
                    <div class="form-field" style="margin-bottom:0;">
                        <label class="app-label">To Date</label>
                        <input type="date" name="to_date" class="app-input" value="{{ old('to_date') }}" min="{{ now()->subMonth()->startOfMonth()->toDateString() }}" required onchange="calcDays()">
                    </div>
                </div>

                <div id="days-display" style="background:var(--brand-t);border-radius:10px;padding:10px 14px;margin-top:12px;margin-bottom:16px;display:none;">
                    <span style="font-weight:800;color:var(--brand);font-size:14px;" id="days-count">0 days</span>
                    <span style="font-size:12px;color:var(--muted);"> of leave requested</span>
                </div>

                <div class="form-field">
                    <label class="app-label">Half Day</label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:600;">
                        <input type="checkbox" name="is_half_day" value="1" @checked(old('is_half_day'))> Apply as half day
                    </label>
                </div>

                <div class="form-field">
                    <label class="app-label">Reason <span style="text-transform:none;color:var(--muted);font-weight:600;">(required)</span></label>
                    <textarea name="reason" class="app-input app-textarea" placeholder="Please describe the reason for your leave..." required>{{ old('reason') }}</textarea>
                </div>

                <div class="form-field">
                    <label class="app-label">Supporting Documents <span style="text-transform:none;color:var(--muted);font-weight:600;">(optional)</span></label>
                    <input type="file" name="documents[]" class="app-input" multiple accept="image/*,.pdf">
                    <div style="font-size:11.5px;color:var(--muted);margin-top:5px;">Medical certificate, etc. Max 5MB per file.</div>
                </div>

                <button type="submit" class="app-btn btn-blue">
                    <i class="fas fa-paper-plane"></i> Submit Application
                </button>
            </form>
        </div>
    </div>
</div>

<!-- HISTORY TAB -->
<div id="panel-history" class="section" style="display:none;">
    @if($leaves->isEmpty())
    <div style="text-align:center;padding:48px 20px;color:var(--muted);">
        <i class="fas fa-file-alt" style="font-size:40px;display:block;margin-bottom:10px;opacity:.25;"></i>
        No leave applications yet.
    </div>
    @else
    <div class="app-card">
        @foreach($leaves as $leave)
        <div style="padding:14px 16px;border-bottom:1px solid var(--surface-2);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px;">
                <div>
                    <div style="font-weight:800;font-size:14px;color:var(--text-primary);">{{ $leave->leaveType->name ?? ucfirst((string) $leave->leave_type) }}</div>
                    <div style="font-size:12.5px;color:var(--muted);margin-top:2px;">
                        {{ $leave->from_date->format('d M') }} – {{ $leave->to_date->format('d M Y') }}
                        <span style="font-weight:700;color:var(--brand);">({{ $leave->total_days }} day{{ $leave->total_days>1?'s':'' }})</span>
                    </div>
                </div>
                <span class="chip chip-{{ $leave->status=='approved' ? 'green' : ($leave->status=='rejected' ? 'red' : ($leave->status=='cancelled' ? 'gray' : 'yellow')) }}" style="font-size:11px;flex-shrink:0;">
                    <i class="fas fa-{{ $leave->status=='approved' ? 'check' : ($leave->status=='rejected' ? 'times' : ($leave->status=='cancelled' ? 'ban' : 'clock')) }}"></i>
                    {{ $leave->statusLabel() }}
                </span>
            </div>
            <div style="font-size:12.5px;color:var(--muted);background:var(--surface-2);border-radius:8px;padding:8px 10px;">
                <i class="fas fa-quote-left" style="font-size:10px;opacity:.4;"></i> {{ $leave->reason }}
            </div>
            @if($leave->admin_note)
            <div style="font-size:12px;color:var(--violet-c);margin-top:6px;"><i class="fas fa-comment"></i> Admin: {{ $leave->admin_note }}</div>
            @endif
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:6px;">
                <div style="font-size:11px;color:var(--muted);">Applied: {{ $leave->created_at->diffForHumans() }}</div>
                @if($leave->isPending())
                <form action="{{ route('employee.leaves.cancel', $leave) }}" method="POST" onsubmit="return confirm('Cancel this leave request?')">
                    @csrf
                    <button type="submit" style="background:none;border:none;color:var(--critical-c);font-family:inherit;font-size:11.5px;font-weight:700;cursor:pointer;padding:0;">
                        <i class="fas fa-ban"></i> Cancel
                    </button>
                </form>
                @endif
            </div>
        </div>
        @endforeach
    </div>
    <div style="padding:12px 0;">{{ $leaves->links() }}</div>
    @endif
</div>

@endsection

@push('scripts')
<script>
function switchTab(tab){
    const tabs = ['apply','history'];
    tabs.forEach(t=>{
        document.getElementById('panel-'+t).style.display = t===tab ? 'block' : 'none';
        const btn = document.getElementById('tab-'+t);
        if(t===tab){
            btn.style.color='var(--brand)'; btn.style.borderBottomColor='var(--brand)';
        } else {
            btn.style.color='var(--muted)'; btn.style.borderBottomColor='transparent';
        }
    });
}

function calcDays(){
    const from = new Date(document.querySelector('[name=from_date]').value);
    const to   = new Date(document.querySelector('[name=to_date]').value);
    const disp = document.getElementById('days-display');
    if(!isNaN(from) && !isNaN(to) && to >= from){
        let days = 0;
        let cur = new Date(from);
        while(cur <= to){ if(cur.getDay()!==0 && cur.getDay()!==6) days++; cur.setDate(cur.getDate()+1); }
        document.getElementById('days-count').textContent = days + ' day' + (days!==1?'s':'');
        disp.style.display = 'block';
    } else { disp.style.display = 'none'; }
}

@if($errors->any() || session('success'))
switchTab('apply');
@endif
</script>
@endpush
