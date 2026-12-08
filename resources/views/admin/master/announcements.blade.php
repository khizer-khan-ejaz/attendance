@extends('admin.layouts.app')
@section('title','Announcements')
@section('content')
<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><span class="card-title">Publish Announcement</span></div>
    <div class="card-body">
        <form action="{{ route('admin.announcements.store') }}" method="POST" class="form-grid">
            @csrf
            <div class="form-group full"><label class="form-label">Title</label><input name="title" class="form-control" required></div>
            <div class="form-group full"><label class="form-label">Message</label><textarea name="body" class="form-control" required></textarea></div>
            <div class="form-group"><label class="form-label">Expires (optional)</label><input type="date" name="expires_at" class="form-control"></div>
            <div class="form-group full"><button class="btn btn-primary" type="submit"><i class="fas fa-bullhorn"></i> Publish</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">Published Announcements</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Title</th><th>Message</th><th>Published</th><th>Expires</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($announcements as $a)
                <tr>
                    <td>{{ $a->title }}</td>
                    <td style="max-width:300px;">{{ \Illuminate\Support\Str::limit($a->body, 60) }}</td>
                    <td>{{ $a->published_at?->format('d M Y') }}</td>
                    <td>{{ $a->expires_at?->format('d M Y') ?? 'Never' }}</td>
                    <td>
                        <form action="{{ route('admin.announcements.destroy', $a) }}" method="POST" onsubmit="return confirm('Delete?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">No announcements published yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
