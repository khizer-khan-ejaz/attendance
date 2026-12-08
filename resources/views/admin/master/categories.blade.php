@extends('admin.layouts.app')
@section('title','Categories')
@section('content')
<!-- <div class="card" style="margin-bottom:20px;">
    <div class="card-header"><span class="card-title">Add Category</span></div>
    <div class="card-body">
        <form action="{{ route('admin.categories.store') }}" method="POST" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
            @csrf
            <div class="form-group" style="flex:1;min-width:220px;margin:0;">
                <label class="form-label">Category name</label>
                <input name="name" class="form-control" placeholder="e.g. Permanent" required>
            </div>
            <button class="btn btn-primary" type="submit"><i class="fas fa-plus"></i> Add Category</button>
        </form>
    </div>
</div> -->

<div class="card">
    <div class="card-header"><span class="card-title">All Categories</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>#</th><th>Name</th><th style="width:220px;">Actions</th></tr></thead>
            <tbody>
                @forelse($categories as $i => $cat)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $cat->name }}</td>
                    <td>
                        <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" onsubmit="return confirm('Delete this category?')" style="display:inline;">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:24px;">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
