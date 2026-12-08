@extends('admin.layouts.app')
@section('title','General Request')
@section('content')
<div style="max-width:1160px;">
    <a href="{{ route('admin.general-requests.index') }}" class="btn btn-outline btn-sm" style="margin-bottom:14px;"><i class="fas fa-arrow-left"></i> Back</a>

    <div style="display:flex;gap:18px;align-items:flex-start;flex-wrap:wrap;">
    <div style="flex:1;min-width:320px;">
        <div class="card">
            <div class="card-header"><span class="card-title">{{ $req->categoryLabel() }}</span></div>
            <div class="card-body">
                <div class="form-grid" style="grid-template-columns:repeat(2,1fr);gap:10px 24px;">
                    <div><b>Employee:</b> {{ $req->employee->user->name ?? '—' }} ({{ $req->employee->employee_id ?? '' }})</div>
                    <div><b>Raised:</b> {{ $req->created_at->format('d M Y, h:i A') }}</div>
                </div>
                <div style="margin-top:12px;background:var(--surface-2);border-radius:8px;padding:10px 12px;font-size:13px;white-space:pre-line;">{{ $req->remarks }}</div>

                <div style="display:flex;gap:10px;align-items:center;margin-top:16px;">
                    <span class="form-label" style="margin:0;">Status</span>
                    <x-status-pill :status="$req->status" type="general" />
                    @if($req->status === 'fulfilled')
                    <span style="font-size:12px;color:var(--muted);"><i class="fas fa-lock"></i> Fulfilled — no further updates.</span>
                    @else
                    <button type="button" class="btn btn-primary btn-sm" onclick="openStatusModal()"><i class="fas fa-pen"></i> Update Status</button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════ RIGHT: UPDATE HISTORY (timeline) ══════════ --}}
    <div style="width:330px;flex-shrink:0;">
        <div class="card">
            <div class="card-header"><span class="card-title"><i class="fas fa-clock-rotate-left"></i> Update History</span></div>
            <div class="card-body">
                @php
                    $events = $req->statusLogs->map(fn($l) => [
                        'at'      => $l->created_at,
                        'title'   => 'Status update to (' . \App\Models\GeneralRequest::labelFor($l->status) . ')',
                        'remarks' => $l->remarks,
                        'by'      => $l->user->name ?? null,
                    ])->push([
                        'at'      => $req->created_at,
                        'title'   => 'Request created',
                        'remarks' => $req->categoryLabel(),
                        'by'      => $req->employee->user->name ?? null,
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
    </div>
</div>

{{-- ══════════ STATUS UPDATE MODAL ══════════ --}}
<div id="statusModal" style="display:none;position:fixed;inset:0;z-index:200;background:rgba(0,0,0,.45);align-items:center;justify-content:center;padding:16px;">
    <div style="background:var(--surface-1);border-radius:12px;max-width:440px;width:100%;box-shadow:var(--shadow-2);">
        <div class="card-header"><span class="card-title">Update Status</span>
            <button type="button" onclick="closeStatusModal()" style="border:none;background:none;font-size:18px;cursor:pointer;color:var(--muted);">&times;</button>
        </div>
        <form action="{{ route('admin.general-requests.status', $req) }}" method="POST" class="card-body">
            @csrf
            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    @foreach(\App\Models\GeneralRequest::statusLabels() as $val => $label)
                    <option value="{{ $val }}" @selected($req->status === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label">Remarks <small style="color:var(--muted);text-transform:none;">(optional)</small></label>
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
.tl-date::after{ content:''; position:absolute; left:5px; top:100%; height:16px; width:2px; background:var(--tl); z-index:0; }
.tl-item{ position:relative; padding:4px 0 18px 26px; }
.tl-item::after{ content:''; position:absolute; left:5px; top:10px; bottom:-10px; width:2px; background:var(--tl); }
.tl-item:last-child::after{ display:none; }
.tl-item::before{ content:''; position:absolute; left:0; top:4px; width:12px; height:12px;
    border-radius:50%; background:var(--tl); z-index:1; }
.tl-title{ font-size:13.5px; color:var(--text-primary); font-weight:600; line-height:1.35; }
.tl-remark{ font-size:12.5px; color:var(--text-secondary); margin-top:2px; }
.tl-time{ font-size:12px; color:var(--muted); margin-top:3px; }
</style>
<script>
function openStatusModal(){ document.getElementById('statusModal').style.display = 'flex'; }
function closeStatusModal(){ document.getElementById('statusModal').style.display = 'none'; }
document.getElementById('statusModal').addEventListener('click', function(e){ if(e.target===this) closeStatusModal(); });
</script>
@endpush
@endsection
