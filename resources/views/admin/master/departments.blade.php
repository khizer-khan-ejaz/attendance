@extends('admin.layouts.app')
@section('title','Departments')
@section('content')
<!-- <div class="card" style="margin-bottom:20px;">
    <div class="card-header"><span class="card-title">Add Department</span></div>
    <div class="card-body">
        <form action="{{ route('admin.departments.store') }}" method="POST" class="form-grid">
            @csrf
            <div class="form-group"><label class="form-label">Company</label>
                <select name="company_id" class="form-control" required>
                    @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Code</label><input name="code" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Parent Department</label>
                <select name="parent_id" class="form-control"><option value="">— None —</option>
                    @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group full"><button class="btn btn-primary" type="submit"><i class="fas fa-plus"></i> Add Department</button></div>
        </form>
    </div>
</div> -->
<div class="card">
    <div class="card-header"><span class="card-title">All Departments</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Code</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($departments as $d)
                <tr>
                    <td>{{ $d->name }}</td><td>{{ $d->code }}</td>
                    <td>
                        <form action="{{ route('admin.departments.destroy', $d) }}" method="POST" onsubmit="return confirm('Delete this department?')" style="display:inline;">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">No departments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
