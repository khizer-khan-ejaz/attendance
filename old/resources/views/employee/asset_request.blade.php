@extends('employee.layouts.app')
@section('title','Asset Request')
@section('content')

<div class="app-header" style="display:flex;align-items:center;gap:12px;">
    <a href="{{ route('employee.assets') }}" style="color:var(--text-primary);font-size:18px;"><i class="fas fa-arrow-left"></i></a>
    <div>
        <div class="app-name" style="font-size:19px;">{{ $req->title }}</div>
        <div class="app-meta">{{ ucfirst($req->type) }} request &middot; {{ $req->created_at->format('d M Y') }}</div>
    </div>
</div>

<div class="section">
    <div class="app-card">
        <div style="padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <span style="font-weight:800;font-size:13px;color:var(--muted);text-transform:uppercase;">Status</span>
                <x-status-pill :status="$req->status" />
            </div>
            @if($req->asset)
            <div style="font-size:13px;margin-bottom:6px;"><b>Asset:</b> {{ $req->asset->name }} ({{ $req->asset->asset_tag }})</div>
            @endif
            @if($req->description)
            <div style="font-size:13px;color:var(--muted);background:var(--surface-2);border-radius:8px;padding:10px 12px;">{{ $req->description }}</div>
            @endif
            @if($req->status === 'pending')
            <form action="{{ route('employee.assets.requests.cancel', $req) }}" method="POST" onsubmit="return confirm('Cancel this request?')" style="margin-top:12px;">
                @csrf
                <button class="app-btn" style="background:var(--surface-2);color:var(--serious-c);"><i class="fas fa-ban"></i> Cancel Request</button>
            </form>
            @endif
        </div>
    </div>

    {{-- Chat --}}
    <div class="section-title" style="margin-top:8px;">Conversation</div>
    <div class="app-card">
        <div style="padding:14px 16px;display:flex;flex-direction:column;gap:10px;max-height:none;">
            @forelse($req->messages as $m)
            @php $mine = $m->user_id === auth()->id(); @endphp
            <div style="display:flex;flex-direction:column;align-items:{{ $mine ? 'flex-end' : 'flex-start' }};">
                <div style="max-width:80%;padding:9px 12px;border-radius:14px;font-size:13px;
                    background:{{ $mine ? 'var(--brand)' : 'var(--surface-2)' }};
                    color:{{ $mine ? '#fff' : 'var(--text-primary)' }};
                    border-bottom-{{ $mine ? 'right' : 'left' }}-radius:4px;">
                    {{ $m->message }}
                </div>
                <div style="font-size:10.5px;color:var(--muted);margin-top:3px;">
                    {{ $mine ? 'You' : ($m->user->name ?? 'Staff') }} &middot; {{ $m->created_at->format('d M, h:i A') }}
                </div>
            </div>
            @empty
            <div style="text-align:center;color:var(--muted);padding:16px;font-size:13px;">
                <i class="fas fa-comments" style="font-size:26px;display:block;margin-bottom:6px;opacity:.25;"></i>
                No messages yet. Start the conversation below.
            </div>
            @endforelse
        </div>

        @if($req->status === 'closed')
        <div style="text-align:center;font-size:12.5px;color:var(--muted);padding:12px 16px;border-top:1px solid var(--surface-2);">
            <i class="fas fa-lock"></i> Request closed — chat is disabled.
        </div>
        @else
        <form action="{{ route('employee.assets.requests.message', $req) }}" method="POST"
              style="display:flex;gap:8px;padding:12px 16px;border-top:1px solid var(--surface-2);">
            @csrf
            <input type="text" name="message" class="app-input" placeholder="Type a message…" required style="flex:1;margin:0;">
            <button class="app-btn btn-blue" style="flex:0 0 52px;width:52px;min-width:0;padding:0;margin:0;"><i class="fas fa-paper-plane"></i></button>
        </form>
        @endif
    </div>
</div>
@endsection
