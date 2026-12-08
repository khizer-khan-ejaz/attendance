@extends('admin.layouts.app')
@section('title','Companies')
@section('content')
<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><span class="card-title">Add Company</span></div>
    <div class="card-body">
        <form action="{{ route('admin.companies.store') }}" method="POST" class="form-grid">
            @csrf
            <div class="form-group"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Code</label><input name="code" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Timezone</label><input name="timezone" class="form-control" value="Asia/Kolkata"></div>
            <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
            <div class="form-group"><label class="form-label">Phone</label><input name="phone" class="form-control"></div>
            <div class="form-group full"><label class="form-label">Address</label><input name="address" class="form-control"></div>
            <div class="form-group full"><button class="btn btn-primary" type="submit"><i class="fas fa-plus"></i> Add Company</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">All Companies</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Code</th><th>Timezone</th><th>Email</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($companies as $c)
                <tr>
                    <td>{{ $c->name }}</td><td>{{ $c->code }}</td><td>{{ $c->timezone }}</td><td>{{ $c->email }}</td>
                    <td>
                        <form action="{{ route('admin.companies.destroy', $c) }}" method="POST" onsubmit="return confirm('Delete this company?')" style="display:inline;">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">No companies yet. Add your first one above.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
