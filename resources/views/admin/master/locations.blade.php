@extends('admin.layouts.app')
@section('title','Locations')
@section('content')
<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><span class="card-title">Add Location</span></div>
    <div class="card-body">
        <form action="{{ route('admin.locations.store') }}" method="POST" class="form-grid">
            @csrf
            <div class="form-group"><label class="form-label">Company</label>
                <select name="company_id" class="form-control" required>
                    @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Code</label><input name="code" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Latitude</label><input name="lat" type="number" step="any" class="form-control"></div>
            <div class="form-group"><label class="form-label">Longitude</label><input name="lng" type="number" step="any" class="form-control"></div>
            <div class="form-group"><label class="form-label">Geo Radius (m)</label><input name="geo_radius" type="number" class="form-control" value="200"></div>
            <div class="form-group full"><label class="form-label">Address</label><input name="address" class="form-control"></div>
            <div class="form-group full"><button class="btn btn-primary" type="submit"><i class="fas fa-plus"></i> Add Location</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">All Locations</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Company</th><th>GPS</th><th>Radius</th><th>QR Check-in</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($locations as $l)
                <tr>
                    <td>{{ $l->name }} <span style="color:var(--muted);">({{ $l->code }})</span></td>
                    <td>{{ $l->company->name ?? '—' }}</td>
                    <td>{{ $l->lat }}, {{ $l->lng }}</td>
                    <td>{{ $l->geo_radius }}m</td>
                    <td><button class="btn btn-outline btn-sm" type="button" onclick="genQr({{ $l->id }})"><i class="fas fa-qrcode"></i> Generate</button></td>
                    <td>
                        <form action="{{ route('admin.locations.destroy', $l) }}" method="POST" onsubmit="return confirm('Delete this location?')" style="display:inline;">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px;">No locations yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
@push('scripts')
<script>
async function genQr(id){
    const res = await fetch(`/admin/locations/${id}/qr`, { method:'POST', headers:{'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content} });
    const data = await res.json();
    alert('QR token (valid ' + data.expires_in_hours + 'h):\n\n' + data.token + '\n\nEncode this into a QR poster; the employee app scans it and posts to /app/attendance/qr.');
}
</script>
@endpush
