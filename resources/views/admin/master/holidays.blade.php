@extends('admin.layouts.app')
@section('title','Holiday Calendar')
@section('content')
<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><span class="card-title" id="formTitle">Add Holiday</span></div>
    <div class="card-body">
        @php
            $autoCompany = auth()->user()->employee->company_id ?? ($companies->first()->id ?? '');
        @endphp
        <form id="holidayForm" action="{{ route('admin.holidays.store') }}" method="POST" class="form-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));align-items:start;">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="">
            {{-- Company is set automatically --}}
            <input type="hidden" name="company_id" id="f_company" value="{{ $autoCompany }}">
            <div class="form-group"><label class="form-label">Name</label><input name="name" id="f_name" class="form-control" required placeholder="Diwali"></div>
            <div class="form-group"><label class="form-label">Date</label><input type="date" name="date" id="f_date" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Type</label>
                <select name="type" id="f_type" class="form-control">
                    <option value="national">National</option>
                    <option value="state">State</option>
                    <option value="optional">Optional</option>
                    <option value="present_required">Present Required</option>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Location</label>
                <select name="location" id="f_location" class="form-control">
                    <option value="">All</option>
                    <option value="office">Office</option>
                    <option value="client">Client</option>
                    <!-- <option value="both">Both</option> -->
                </select>
            </div>
            <div class="full" style="grid-column:1/-1;display:flex;flex-direction:row;gap:10px;">
                <button class="btn btn-primary" type="submit" id="formSubmit" style="flex:0 0 auto;"><i class="fas fa-plus"></i> Add Holiday</button>
                <button class="btn btn-outline" type="button" id="formCancel" hidden onclick="holidayAddMode()" style="flex:0 0 auto;">Cancel</button>
            </div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">Holiday Calendar</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Date</th><th>Type</th><th>Location</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($holidays as $h)
                <tr>
                    <td>{{ $h->name }}</td><td>{{ $h->date->format('d M Y (D)') }}</td>
                    <td>
                        <span class="badge badge-{{ ['optional'=>'pending','present_required'=>'absent'][$h->type] ?? 'approved' }}">{{ ucwords(str_replace('_',' ',$h->type)) }}</span>
                        @if($h->type === 'present_required')
                        <div style="font-size:11px;color:var(--muted);margin-top:3px;">No leave / correction allowed — attendance mandatory.</div>
                        @endif
                    </td>
                    <td>{{ $h->location ? ucfirst($h->location) : 'All' }}</td>
                    <td style="white-space:nowrap;">
                        @php $edit = ['url' => route('admin.holidays.update', $h), 'company_id' => $h->company_id, 'name' => $h->name, 'date' => $h->date->toDateString(), 'type' => $h->type, 'location' => $h->location ?? '']; @endphp
                        <button type="button" class="btn btn-outline btn-sm" onclick="holidayEdit({{ Illuminate\Support\Js::from($edit) }})"><i class="fas fa-pen"></i></button>
                        <form action="{{ route('admin.holidays.destroy', $h) }}" method="POST" onsubmit="return confirm('Delete?')" style="display:inline;">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">No holidays configured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
var holidayStoreUrl = @json(route('admin.holidays.store'));

function holidayEdit(h){
    document.getElementById('holidayForm').action = h.url;
    document.getElementById('formMethod').value = 'PUT';
    document.getElementById('f_company').value  = h.company_id ?? '';
    document.getElementById('f_name').value      = h.name ?? '';
    document.getElementById('f_date').value      = h.date ?? '';
    document.getElementById('f_type').value      = h.type ?? 'national';
    document.getElementById('f_location').value  = h.location ?? '';
    document.getElementById('formTitle').textContent = 'Edit Holiday';
    document.getElementById('formSubmit').innerHTML  = '<i class="fas fa-save"></i> Update Holiday';
    document.getElementById('formCancel').hidden = false;
    window.scrollTo({top:0, behavior:'smooth'});
}

function holidayAddMode(){
    var f = document.getElementById('holidayForm');
    f.reset();
    f.action = holidayStoreUrl;
    document.getElementById('formMethod').value = '';
    document.getElementById('formTitle').textContent = 'Add Holiday';
    document.getElementById('formSubmit').innerHTML  = '<i class="fas fa-plus"></i> Add Holiday';
    document.getElementById('formCancel').hidden = true;
}
</script>
@endpush
@endsection
