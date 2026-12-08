@extends('employee.layouts.app')
@section('title','My Assets')
@section('content')

<div class="app-header">
    <div class="app-name" style="font-size:20px;">My Assets</div>
    <div class="app-meta">Assigned items and asset requests</div>
</div>

{{-- ══════════ TABS ══════════ --}}
<div style="background:#fff;border-bottom:1px solid var(--border);display:flex;">
    <button type="button" class="asset-tab active" data-tab="asset" style="flex:1;padding:14px 6px;border:none;background:none;font-family:inherit;font-size:13.5px;font-weight:800;color:var(--brand);border-bottom:3px solid var(--brand);cursor:pointer;">
        <i class="fas fa-box"></i> Asset
    </button>
    <button type="button" class="asset-tab" data-tab="request" style="flex:1;padding:14px 6px;border:none;background:none;font-family:inherit;font-size:13.5px;font-weight:800;color:var(--muted);border-bottom:3px solid transparent;cursor:pointer;">
        <i class="fas fa-plus-circle"></i> Request
    </button>
    <button type="button" class="asset-tab" data-tab="history" style="flex:1;padding:14px 6px;border:none;background:none;font-family:inherit;font-size:13.5px;font-weight:800;color:var(--muted);border-bottom:3px solid transparent;cursor:pointer;">
        <i class="fas fa-history"></i> History
    </button>
</div>

<div class="section">

    {{-- ══════════ TAB: ASSET ══════════ --}}
    <div class="asset-pane" data-pane="asset">
        <div class="app-card">
            @forelse($assets as $a)
            <div class="list-item" style="cursor:default;{{ $a->status=='returned' ? 'opacity:.7;' : '' }}">
                <div class="list-icon" style="background:var(--brand-t);color:var(--brand);"><i class="fas {{ $a->status=='returned' ? 'fa-rotate-left' : 'fa-box' }}"></i></div>
                <div class="list-meta">
                    <div class="list-title">{{ $a->name }}</div>
                    <div class="list-sub">{{ $a->asset_tag }}
                        @if($a->type) &middot; {{ $a->type }} @endif
                        @if($a->with_bag) &middot; Bag @endif
                        @if($a->with_mouse) &middot; Mouse @endif</div>
                    <div class="list-sub">
                        @if($a->issue_date) Issued {{ $a->issue_date->format('d M Y') }} @endif
                        @if($a->return_date) &middot; Returned {{ $a->return_date->format('d M Y') }} @endif
                    </div>
                </div>
                <span class="chip chip-{{ $a->status=='returned' ? 'red' : 'green' }}" style="font-size:11px;">{{ ucfirst($a->status) }}</span>
            </div>
            @empty
            <div style="padding:28px;text-align:center;color:var(--muted);">
                <i class="fas fa-box-open" style="font-size:32px;display:block;margin-bottom:8px;opacity:.25;"></i>No assets assigned to you.
            </div>
            @endforelse
        </div>
    </div>

    {{-- ══════════ TAB: REQUEST ══════════ --}}
    <div class="asset-pane" data-pane="request" hidden>
        <div class="app-card">
            <div class="app-card-header"><div class="app-card-title"><i class="fas fa-plus-circle" style="color:var(--brand);"></i> Raise Asset Request</div></div>
            <div class="app-card-body">
                <form action="{{ route('employee.assets.requests.store') }}" method="POST">
                    @csrf
                    @if($errors->any())<div class="app-alert error" style="margin-bottom:16px;">{{ $errors->first() }}</div>@endif

                    <div class="form-field">
                        <label class="app-label">Request Type</label>
                        <select name="type" class="app-input" id="req_type" required>
                            <option value="new">New Asset</option>
                            <option value="repair">Repair / Issue</option>
                            <option value="return">Return Asset</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="form-field">
                        <label class="app-label">Item / Title</label>
                        <input type="text" name="title" class="app-input" placeholder="e.g. Laptop, Mouse, Charger not working" required>
                    </div>

                    <div class="form-field" id="asset_pick_field">
                        <label class="app-label">Related Asset <span style="text-transform:none;color:var(--muted);font-weight:600;">(for repair / return)</span></label>
                        <select name="asset_id" class="app-input">
                            <option value="">— None —</option>
                            @foreach($assets->where('status', 'issued') as $a)
                            <option value="{{ $a->id }}">{{ $a->name }} ({{ $a->asset_tag }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-field">
                        <label class="app-label">Description</label>
                        <textarea name="description" class="app-input app-textarea" placeholder="Explain what you need..."></textarea>
                    </div>

                    <button type="submit" class="app-btn btn-blue"><i class="fas fa-paper-plane"></i> Submit Request</button>
                </form>
            </div>
        </div>
    </div>

    {{-- ══════════ TAB: HISTORY ══════════ --}}
    <div class="asset-pane" data-pane="history" hidden>
        <div class="app-card">
            @forelse($requests as $r)
            <a href="{{ route('employee.assets.requests.show', $r) }}" class="list-item" style="text-decoration:none;color:inherit;">
                <div class="list-icon" style="background:var(--surface-2);color:var(--text-primary);">
                    <i class="fas {{ ['new'=>'fa-box','repair'=>'fa-screwdriver-wrench','return'=>'fa-rotate-left','other'=>'fa-circle-question'][$r->type] ?? 'fa-box' }}"></i>
                </div>
                <div class="list-meta">
                    <div class="list-title">{{ $r->title }}</div>
                    <div class="list-sub">
                        {{ ucfirst($r->type) }} &middot; {{ $r->created_at->format('d M Y') }}
                        @if($r->messages_count) &middot; <i class="fas fa-comment-dots"></i> {{ $r->messages_count }} @endif
                    </div>
                </div>
                <x-status-pill :status="$r->status" />
            </a>
            @empty
            <div style="padding:28px;text-align:center;color:var(--muted);">
                <i class="fas fa-inbox" style="font-size:32px;display:block;margin-bottom:8px;opacity:.25;"></i>No requests yet.
            </div>
            @endforelse
        </div>
    </div>

</div>

@push('scripts')
<script>
// Tab switching (Asset / Request / History). Deep-link via #request or #history.
(function(){
    var tabs  = document.querySelectorAll('.asset-tab');
    var panes = document.querySelectorAll('.asset-pane');
    function show(name){
        tabs.forEach(function(t){
            var on = t.dataset.tab===name;
            t.classList.toggle('active', on);
            t.style.color = on ? 'var(--brand)' : 'var(--muted)';
            t.style.borderBottomColor = on ? 'var(--brand)' : 'transparent';
        });
        panes.forEach(function(p){ p.hidden = (p.dataset.pane!==name); });
    }
    tabs.forEach(function(t){ t.addEventListener('click', function(){ show(t.dataset.tab); location.hash = t.dataset.tab; }); });
    var start = (location.hash || '').replace('#','');
    if (['asset','request','history'].indexOf(start) !== -1) show(start);
    @if($errors->any()) show('request'); @endif
})();

// Show the "related asset" picker only for repair/return requests.
(function(){
    var type = document.getElementById('req_type');
    var field = document.getElementById('asset_pick_field');
    function sync(){ field.style.display = (type.value==='repair'||type.value==='return') ? '' : 'none'; }
    type.addEventListener('change', sync); sync();
})();
</script>
@endpush
@endsection
