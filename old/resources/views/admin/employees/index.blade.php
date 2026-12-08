@extends('admin.layouts.app')
@section('title','Employees')

@section('content')
<div class="card" style="margin-bottom:16px;">
    <div class="card-header">
        <span class="card-title">Filters</span>
        <a href="{{ route('admin.employees.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add Employee</a>
    </div>
    <div class="card-body">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
            <input type="text" name="search" class="form-control" placeholder="Search name, email, ID..." value="{{ request('search') }}" style="flex:1 1 220px;">
            <select name="department" class="form-control" style="flex:1 1 160px;">
                <option value="">All Departments</option>
                @foreach($departments as $dept)
                <option value="{{ $dept->id }}" {{ request('department')==$dept->id ? 'selected':'' }}>{{ $dept->name }}</option>
                @endforeach
            </select>
            <select name="category" class="form-control" style="flex:1 1 150px;">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ request('category')==$cat->id ? 'selected':'' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="status" class="form-control" style="flex:1 1 130px;">
                <option value="">All Status</option>
                <option value="active"   {{ request('status')=='active'   ? 'selected':'' }}>Active</option>
                <option value="inactive" {{ request('status')=='inactive' ? 'selected':'' }}>Inactive</option>
            </select>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            <a href="{{ route('admin.employees.index') }}" class="btn btn-outline"><i class="fas fa-rotate-left"></i> Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">All Employees</span>
        <span style="font-size:12.5px;color:var(--text-secondary);">{{ $employees->total() }} total</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>ID</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Category</th>
                    <th>Radius Check</th>
                    <th>Joining Date</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th width="150">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $emp)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            @if($emp->photo)
                            <img src="{{ Storage::url($emp->photo) }}" style="width:36px;height:36px;border-radius:50%;object-fit:cover;border:2px solid var(--border);">
                            @else
                            <div style="width:36px;height:36px;border-radius:50%;background:var(--brand-t);color:var(--brand);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;">{{ strtoupper(substr($emp->user->name,0,1)) }}</div>
                            @endif
                            <div>
                                <div style="font-weight:600;font-size:13px;">{{ $emp->user->name }}</div>
                                <div style="font-size:12px;color:var(--text-secondary);">{{ $emp->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td style="font-weight:600;color:var(--brand);">{{ $emp->employee_id }}</td>
                    <td>{{ $emp->departmentRef->name ?? '' }}</td>
                    <td>{{ $emp->designationRef->name ?? '' }}</td>
                    <td>{{ $emp->category->name ?? '—' }}</td>
                    <td>
                        <span class="badge" style="background: {{ $emp->geo_radius_check ? '#d1fae5' : 'var(--surface-2)' }}; color: {{ $emp->geo_radius_check ? '#166534' : 'var(--text-secondary)' }}; padding:4px 8px; border-radius:999px; font-size:12px;">
                            {{ $emp->geo_radius_check ? 'Yes' : 'No' }}
                        </span>
                    </td>
                    <td>{{ \Carbon\Carbon::parse($emp->joining_date)->format('d M Y') }}</td>
                    <td>{{ $emp->phone ?? '--' }}</td>
                    <td><span class="badge badge-{{ $emp->status }}">{{ ucfirst($emp->status) }}</span></td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="{{ route('admin.employees.show', $emp) }}" class="btn btn-outline btn-sm" title="View"><i class="fas fa-eye"></i></a>
                            <a href="{{ route('admin.employees.edit', $emp) }}" class="btn btn-warning btn-sm" title="Edit"><i class="fas fa-edit"></i></a>
                            <a href="{{ route('admin.attendance.employee', $emp) }}" class="btn btn-outline btn-sm" title="Attendance"><i class="fas fa-calendar-check"></i></a>
                            <form action="{{ route('admin.employees.toggle-status', $emp) }}" method="POST" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $emp->status=='active' ? 'btn-danger':'btn-success' }}" title="{{ $emp->status=='active' ? 'Deactivate':'Activate' }}">
                                    <i class="fas fa-{{ $emp->status=='active' ? 'ban':'check' }}"></i>
                                </button>
                            </form>
                            <form action="{{ route('admin.employees.destroy', $emp) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete this employee?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" title="Delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" style="text-align:center;padding:32px;color:var(--muted);">No employees found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:16px 20px;">
        {{ $employees->withQueryString()->links() }}
    </div>
</div>
@endsection
