@extends('admin.layouts.app')
@section('title','Designations')
@section('content')
<!-- <div class="card" style="margin-bottom:20px;">
    <div class="card-header"><span class="card-title">Add Designation</span></div>
    <div class="card-body">
        <form action="{{ route('admin.designations.store') }}" method="POST" class="form-grid">
            @csrf
            <div class="form-group"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Department</label>
                <select name="department_id" class="form-control"><option value="">— None —</option>
                    @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label">Grade</label><input name="grade" class="form-control"></div>
            <div class="form-group full"><button class="btn btn-primary" type="submit"><i class="fas fa-plus"></i> Add Designation</button></div>
        </form>
    </div>
</div> -->
<div class="card">
    <div class="card-header"><span class="card-title">All Designations</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Department</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($designations as $d)
                <tr>
                    <td>{{ $d->name }}</td>
                    <td>{{ $d->department->name ?? '—' }}</td>
                    <td>
                        <form action="{{ route('admin.designations.destroy', $d) }}" method="POST" onsubmit="return confirm('Delete?')" style="display:inline;">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">No designations yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
