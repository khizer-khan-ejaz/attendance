@extends('admin.layouts.app')
@section('title','Asset Request')
@section('content')
<div style="max-width:1160px;">
    <a href="{{ route('admin.asset-requests.index') }}" class="btn btn-outline btn-sm" style="margin-bottom:14px;"><i class="fas fa-arrow-left"></i> Back</a>

    <div style="display:flex;gap:18px;align-items:flex-start;flex-wrap:wrap;">
    <div style="flex:1;min-width:320px;">

    <div class="card" style="margin-bottom:18px;">
        <div class="card-header"><span class="card-title">{{ $req->title }}</span></div>
        <div class="card-body">
            <div class="form-grid" style="grid-template-columns:repeat(2,1fr);gap:10px 24px;">
                <div><b>Employee:</b> {{ $req->employee->user->name ?? '—' }} ({{ $req->employee->employee_id ?? '' }})</div>
                <div><b>Type:</b> {{ ucfirst($req->type) }}</div>
                <div><b>Asset:</b> {{ $req->asset ? $req->asset->name.' ('.$req->asset->asset_tag.')' : '—' }}</div>
                <div><b>Raised:</b> {{ $req->created_at->format('d M Y, h:i A') }}</div>
            </div>
            @if($req->description)
            <div style="margin-top:12px;background:var(--surface-2);border-radius:8px;padding:10px 12px;font-size:13px;">{{ $req->description }}</div>
            @endif

            <div style="display:flex;gap:10px;align-items:center;margin-top:16px;">
                <span class="form-label" style="margin:0;">Status</span>
                <x-status-pill :status="$req->status" />
                @if($req->status === 'closed')
                <span style="font-size:12px;color:var(--muted);"><i class="fas fa-lock"></i> Closed — no further updates.</span>
                @else
                <button type="button" class="btn btn-primary btn-sm" onclick="openStatusModal()"><i class="fas fa-pen"></i> Update Status</button>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">Conversation</span></div>
        <div class="card-body">
            <div id="chatBox" style="display:flex;flex-direction:column;gap:10px;margin-bottom:14px;max-height:360px;overflow-y:auto;">
                @forelse($req->messages as $m)
                @php $mine = $m->user_id === auth()->id(); @endphp
                <div data-msg-id="{{ $m->id }}" style="display:flex;flex-direction:column;align-items:{{ $mine ? 'flex-end' : 'flex-start' }};">
                    <div style="max-width:75%;padding:9px 12px;border-radius:14px;font-size:13px;
                        background:{{ $mine ? 'var(--brand)' : 'var(--surface-2)' }};
                        color:{{ $mine ? '#fff' : 'var(--text-primary)' }};
                        border-bottom-{{ $mine ? 'right' : 'left' }}-radius:4px;">{{ $m->message }}</div>
                    <div style="font-size:11px;color:var(--muted);margin-top:3px;">{{ $m->user->name ?? 'User' }} &middot; {{ $m->created_at->format('d M, h:i A') }}</div>
                </div>
                @empty
                <div id="chatEmpty" style="text-align:center;color:var(--muted);padding:16px;">No messages yet.</div>
                @endforelse
            </div>
            @if($req->status === 'closed')
            <div style="text-align:center;font-size:12.5px;color:var(--muted);background:var(--surface-2);border-radius:8px;padding:10px;">
                <i class="fas fa-lock"></i> Request closed — chat is disabled.
            </div>
            @else
            <form id="chatForm" action="{{ route('admin.asset-requests.message', $req) }}" method="POST" style="display:flex;gap:8px;">
                @csrf
                <input type="text" name="message" class="form-control" placeholder="Reply to employee…" required style="flex:1;">
                <button class="btn btn-primary btn-sm" type="submit"><i class="fas fa-paper-plane"></i> Send</button>
            </form>
            @endif
        </div>
    </div>

    </div> {{-- /left column --}}

    {{-- ══════════ RIGHT: UPDATE HISTORY (timeline) ══════════ --}}
    <div style="width:330px;flex-shrink:0;">
        <div class="card">
            <div class="card-header"><span class="card-title"><i class="fas fa-clock-rotate-left"></i> Update History</span></div>
            <div class="card-body">
                @php
                    // Merge the creation event with every status update, newest first.
                    $events = $req->statusLogs->map(fn($l) => [
                        'at'      => $l->created_at,
                        'title'   => 'Status update to (' . \App\Models\AssetRequest::labelFor($l->status) . ')',
                        'remarks' => $l->remarks,
                        'by'      => $l->user->name ?? null,
                        'color'   => \App\Models\AssetRequest::colorFor($l->status),
                    ])->push([
                        'at'      => $req->created_at,
                        'title'   => 'Request created',
                        'remarks' => $req->title,
                        'by'      => $req->employee->user->name ?? null,
                        'color'   => '#9caf95',
                    ])->sortByDesc('at')->values();
                    $grouped = $events->groupBy(fn($e) => $e['at']->format('d M Y'));
                @endphp

                <div class="tl">
                    @foreach($grouped as $date => $items)
                    <div class="tl-date">{{ $date }}</div>
                    @foreach($items as $e)
                    <div class="tl-item">
                        <div class="tl-title">{{ $e['title'] }}</div>
                        @if($e['remarks'])<div class="tl-remark">{{ $e['remarks'] }}</div>@endif
                        <div class="tl-time">{{ $e['at']->format('h:i A') }}@if($e['by']) &middot; {{ $e['by'] }}@endif</div>
                    </div>
                    @endforeach
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    </div> {{-- /flex row --}}
</div>

{{-- ══════════ STATUS UPDATE MODAL ══════════ --}}
<div id="statusModal" style="display:none;position:fixed;inset:0;z-index:200;background:rgba(0,0,0,.45);align-items:center;justify-content:center;padding:16px;">
    <div style="background:var(--surface-1);border-radius:12px;max-width:440px;width:100%;box-shadow:var(--shadow-2);">
        <div class="card-header"><span class="card-title">Update Status</span>
            <button type="button" onclick="closeStatusModal()" style="border:none;background:none;font-size:18px;cursor:pointer;color:var(--muted);">&times;</button>
        </div>
        <form action="{{ route('admin.asset-requests.status', $req) }}" method="POST" class="card-body">
            @csrf
            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    @foreach(['pending'=>'Pending','rejected'=>'Rejected','cancelled'=>'Cancelled','wip'=>'WIP','approved'=>'Approved','resolved'=>'Resolved','closed'=>'Closed'] as $val=>$label)
                    <option value="{{ $val }}" @selected($req->status===$val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label">Remarks <small style="color:var(--muted);text-transform:none;">(optional — shared with employee in chat)</small></label>
                <textarea name="remarks" class="form-control" rows="3" placeholder="Reason / note for this status change…"></textarea>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline btn-sm" onclick="closeStatusModal()">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<style>
.tl{ --tl:#9caf95; position:relative; }
.tl-date{ display:inline-block; position:relative; z-index:2; background:var(--tl); color:#fff; font-weight:700; font-size:12.5px;
    padding:5px 12px; border-radius:8px; margin:6px 0 2px; }
/* short connector from the date pill down to its first dot (always shown) */
.tl-date::after{ content:''; position:absolute; left:5px; top:100%; height:16px; width:2px; background:var(--tl); z-index:0; }
.tl-item{ position:relative; padding:4px 0 18px 26px; }
/* connecting line: from this dot's centre (top:10) to the next dot's centre
   (bottom:-10, i.e. 10px into the next item where its dot centre sits) */
.tl-item::after{ content:''; position:absolute; left:5px; top:10px; bottom:-10px; width:2px; background:var(--tl); }
.tl-item:last-child::after{ display:none; }
/* dot sits on top of the line and hides its ends (centre at 10px = 4 + 12/2) */
.tl-item::before{ content:''; position:absolute; left:0; top:4px; width:12px; height:12px;
    border-radius:50%; background:var(--tl); z-index:1; }
.tl-title{ font-size:13.5px; color:var(--text-primary); font-weight:600; line-height:1.35; }
.tl-remark{ font-size:12.5px; color:var(--text-secondary); margin-top:2px; }
.tl-time{ font-size:12px; color:var(--muted); margin-top:3px; }
</style>
<script>
// Keep the chat scrolled to the newest message (incl. status-change notes).
(function(){ var b=document.getElementById('chatBox'); if(b) b.scrollTop=b.scrollHeight; })();
function openStatusModal(){ document.getElementById('statusModal').style.display = 'flex'; }
function closeStatusModal(){ document.getElementById('statusModal').style.display = 'none'; }
document.getElementById('statusModal').addEventListener('click', function(e){ if(e.target===this) closeStatusModal(); });

// Live chat: new messages appear every 5s and replies send without a page reload.
(function(){
    var box = document.getElementById('chatBox'); if (!box) return;
    var feed = @json(route('admin.asset-requests.messages', $req));
    function lastId(){ var n = box.querySelectorAll('[data-msg-id]'); return n.length ? n[n.length-1].dataset.msgId : 0; }
    function add(m){
        if (box.querySelector('[data-msg-id="'+m.id+'"]')) return;
        document.getElementById('chatEmpty')?.remove();
        var w = document.createElement('div');
        w.dataset.msgId = m.id;
        w.style.cssText = 'display:flex;flex-direction:column;align-items:'+(m.mine?'flex-end':'flex-start')+';';
        var b = document.createElement('div');
        b.style.cssText = 'max-width:75%;padding:9px 12px;border-radius:14px;font-size:13px;background:'+(m.mine?'var(--brand)':'var(--surface-2)')+';color:'+(m.mine?'#fff':'var(--text-primary)')+';border-bottom-'+(m.mine?'right':'left')+'-radius:4px;';
        b.textContent = m.message;
        var t = document.createElement('div');
        t.style.cssText = 'font-size:11px;color:var(--muted);margin-top:3px;';
        t.textContent = m.name + ' · ' + m.time;
        w.appendChild(b); w.appendChild(t); box.appendChild(w);
        box.scrollTop = box.scrollHeight;
    }
    function poll(){
        fetch(feed + '?after=' + lastId(), {headers:{'Accept':'application/json'}, credentials:'same-origin'})
            .then(function(r){ return r.ok ? r.json() : []; }).then(function(l){ l.forEach(add); }).catch(function(){});
    }
    setInterval(poll, 5000);

    var form = document.getElementById('chatForm');
    form && form.addEventListener('submit', function(e){
        e.preventDefault();
        var input = form.querySelector('[name=message]'); if (!input.value.trim()) return;
        var btn = form.querySelector('button'); btn.disabled = true;
        fetch(form.action, {method:'POST', body:new FormData(form), headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
            .then(function(r){ return r.json(); })
            .then(function(m){ if (m.id) { add(m); input.value = ''; } else if (m.error) alert(m.error); })
            .catch(function(){ form.submit(); })
            .finally(function(){ btn.disabled = false; input.focus(); });
    });
})();
</script>
@endpush
@endsection
