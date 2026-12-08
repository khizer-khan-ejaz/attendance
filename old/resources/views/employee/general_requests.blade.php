@extends('employee.layouts.app')
@section('title','General Request')
@section('content')

<div class="app-header">
    <div class="app-name" style="font-size:20px;">General Request</div>
    <div class="app-meta">Payroll, documents, policy queries and more</div>
</div>

{{-- ══════════ TABS ══════════ --}}
<div style="background:#fff;border-bottom:1px solid var(--border);display:flex;">
    <button type="button" class="gr-tab" data-tab="list" style="flex:1;padding:14px 6px;border:none;background:none;font-family:inherit;font-size:13.5px;font-weight:800;color:var(--brand);border-bottom:3px solid var(--brand);cursor:pointer;">
        <i class="fas fa-list"></i> My Requests
    </button>
    <button type="button" class="gr-tab" data-tab="raise" style="flex:1;padding:14px 6px;border:none;background:none;font-family:inherit;font-size:13.5px;font-weight:800;color:var(--muted);border-bottom:3px solid transparent;cursor:pointer;">
        <i class="fas fa-plus-circle"></i> Raise Request
    </button>
</div>

<div class="section">

    {{-- ══════════ TAB: MY REQUESTS ══════════ --}}
    <div class="gr-pane" data-pane="list">
        <div class="app-card">
            @forelse($requests as $r)
            <div style="padding:14px 16px;border-bottom:1px solid var(--surface-2);">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:6px;">
                    <div>
                        <div style="font-weight:800;font-size:14px;">{{ $r->categoryLabel() }}</div>
                        <div style="font-size:12px;color:var(--muted);margin-top:2px;">{{ $r->created_at->format('d M Y, h:i A') }}</div>
                    </div>
                    <x-status-pill :status="$r->status" type="general" />
                </div>
                <div style="font-size:12.5px;color:var(--muted);background:var(--surface-2);border-radius:8px;padding:8px 10px;">{{ $r->remarks }}</div>
            </div>
            @empty
            <div style="padding:32px;text-align:center;color:var(--muted);">
                <i class="fas fa-inbox" style="font-size:32px;display:block;margin-bottom:8px;opacity:.25;"></i>No requests yet.
            </div>
            @endforelse
        </div>
    </div>

    {{-- ══════════ TAB: RAISE REQUEST ══════════ --}}
    <div class="gr-pane" data-pane="raise" hidden>
        <div class="app-card">
            <div class="app-card-body">
                <form action="{{ route('employee.general-requests.store') }}" method="POST">
                    @csrf
                    @if($errors->any())<div class="app-alert error" style="margin-bottom:16px;">{{ $errors->first() }}</div>@endif

                    <div class="form-field">
                        <label class="app-label">Request Type</label>
                        <select name="category" class="app-input" required>
                            <option value="">— Select —</option>
                            @foreach($categories as $key => $label)
                            <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-field">
                        <label class="app-label">Remarks</label>
                        <textarea name="remarks" class="app-input app-textarea" placeholder="Describe your request..." required>{{ old('remarks') }}</textarea>
                    </div>

                    <button type="submit" class="app-btn btn-blue"><i class="fas fa-paper-plane"></i> Submit Request</button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function(){
    var tabs  = document.querySelectorAll('.gr-tab');
    var panes = document.querySelectorAll('.gr-pane');
    function show(name){
        tabs.forEach(function(t){
            var on = t.dataset.tab === name;
            t.style.color = on ? 'var(--brand)' : 'var(--muted)';
            t.style.borderBottomColor = on ? 'var(--brand)' : 'transparent';
        });
        panes.forEach(function(p){ p.hidden = p.dataset.pane !== name; });
    }
    tabs.forEach(function(t){ t.addEventListener('click', function(){ show(t.dataset.tab); }); });
    @if($errors->any()) show('raise'); @endif
})();
</script>
@endpush
@endsection
