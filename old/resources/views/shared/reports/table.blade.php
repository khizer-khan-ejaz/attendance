@extends('admin.layouts.app')
@section('title', $title)
@section('content')
@php
    $role = auth()->user()->role;
    $months = [1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];
@endphp
<div class="card" style="margin-bottom:14px;">
    <div class="card-header">
        <span class="card-title">{{ $title }}</span>
        <div style="display:flex;gap:8px;">
            @if($exportKey && \Illuminate\Support\Facades\Route::has("$role.reports.export"))
            <a href="{{ route("$role.reports.export", array_merge(['report' => $exportKey], request()->only('month','year','employee_id','category_id','worktype','asset_status'))) }}" class="btn btn-outline btn-sm"><i class="fas fa-download"></i> Export CSV</a>
            @endif
            <a href="{{ route("$role.reports") }}" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> All Reports</a>
        </div>
    </div>

    @if($filter['show'] ?? false)
    <div class="card-body">
        <form method="GET">
            <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;">
            @if($filter['show_month'])
            <div style="display:flex;flex-direction:column;gap:4px;flex:1 1 140px;">
                <label style="font-size:12px;font-weight:600;color:var(--text-secondary);">Month</label>
                <select name="month" class="form-control" style="width:100%;">
                    @foreach($months as $m => $name)
                    <option value="{{ $m }}" @selected($filter['month'] === $m)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div style="display:flex;flex-direction:column;gap:4px;flex:1 1 110px;">
                <label style="font-size:12px;font-weight:600;color:var(--text-secondary);">Year</label>
                <select name="year" class="form-control" style="width:100%;">
                    @foreach($filter['years'] as $y)
                    <option value="{{ $y }}" @selected($filter['year'] === $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            @if(($filter['show_category'] ?? false) && $filter['categories']->isNotEmpty())
            <div style="display:flex;flex-direction:column;gap:4px;flex:1 1 150px;">
                <label style="font-size:12px;font-weight:600;color:var(--text-secondary);">Category</label>
                <select name="category_id" class="form-control" style="width:100%;">
                    <option value="">All categories</option>
                    @foreach($filter['categories'] as $cat)
                    <option value="{{ $cat->id }}" @selected((string) $filter['category_id'] === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            @if($filter['show_location'] ?? false)
            <div style="display:flex;flex-direction:column;gap:4px;flex:1 1 130px;">
                <label style="font-size:12px;font-weight:600;color:var(--text-secondary);">Location</label>
                <select name="worktype" class="form-control" style="width:100%;">
                    <option value="">All</option>
                    <option value="office" @selected($filter['worktype'] === 'office')>Office</option>
                    <option value="client" @selected($filter['worktype'] === 'client')>Client</option>
                </select>
            </div>
            @endif
            @if($filter['show_asset_status'] ?? false)
            <div style="display:flex;flex-direction:column;gap:4px;flex:1 1 130px;">
                <label style="font-size:12px;font-weight:600;color:var(--text-secondary);">Status</label>
                <select name="asset_status" class="form-control" style="width:100%;">
                    <option value="">All</option>
                    @foreach(['issued' => 'Issued', 'returned' => 'Returned'] as $val => $label)
                    <option value="{{ $val }}" @selected($filter['asset_status'] === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            @if($filter['show_employee'])
            <div style="display:flex;flex-direction:column;gap:4px;flex:1 1 150px;">
                <label style="font-size:12px;font-weight:600;color:var(--text-secondary);">Employee</label>
                <x-emp-combo name="employee_id" :employees="$filter['employees']" :selected="$filter['employee_id']" width="100%" :autosubmit="false" />
            </div>
            @endif
            </div>
            <div style="display:flex;gap:10px;margin-top:12px;">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Apply</button>
                <a href="{{ url()->current() }}" class="btn btn-outline btn-sm">Reset</a>
            </div>
        </form>
    </div>
    @endif
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table" id="reportTable">
            <thead><tr>@foreach($columns as $col)<th class="sortable" style="cursor:pointer;user-select:none;white-space:nowrap;">{{ $col['label'] }} <span class="sort-ind" style="opacity:.35;font-size:11px;">↕</span></th>@endforeach</tr></thead>
            <tbody>
                @forelse($rows as $row)
                <tr>@foreach($columns as $col)<td>{!! $col['render']($row) !!}</td>@endforeach</tr>
                @empty
                <tr><td colspan="{{ count($columns) }}" style="text-align:center;color:var(--muted);padding:28px;">No records found for this report.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if(method_exists($rows, 'links'))
    <div class="card-body">{{ $rows->links() }}</div>
    @endif
</div>

@if(!empty($filter['emp_detail_url']))
<style>
    #empModal{position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:1000;display:none;align-items:flex-start;justify-content:center;padding:32px 16px;overflow:auto;}
    #empModal.show{display:flex;}
    #empModal .em-panel{background:var(--surface-1);border-radius:14px;max-width:1040px;width:100%;box-shadow:var(--shadow-2);}
    #empModal .em-head{display:flex;align-items:center;gap:12px;padding:16px 20px;border-bottom:1px solid var(--border);}
    #empModal .em-body{padding:18px 20px;}
    .em-legend{display:flex;flex-wrap:wrap;gap:6px;margin:4px 0 16px;}
    .em-legend span{font-size:11px;padding:3px 8px;border-radius:20px;font-weight:600;}
    .em-cal-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
    .em-cal h4{margin:0 0 6px;font-size:13px;font-weight:700;}
    .em-cal table{width:100%;border-collapse:collapse;}
    .em-cal th{font-size:10px;color:var(--text-secondary);font-weight:600;padding:2px;text-align:center;}
    .em-cal td{padding:2px;text-align:center;}
    .att-cell{width:30px;height:30px;border-radius:6px;display:inline-flex;flex-direction:column;align-items:center;justify-content:center;font-size:9px;font-weight:700;line-height:1.1;}
    .att-cell .d{font-size:10px;}
    .att-P{background:var(--good-t);color:var(--good-c);}
    .att-L{background:var(--warning-t);color:var(--warning-c);}
    .att-A{background:var(--critical-t);color:var(--critical-c);}
    .att-V{background:var(--violet-t);color:var(--violet);}
    .att-H{background:var(--serious-t);color:var(--serious-c);}
    .att-W{background:var(--surface-2);color:var(--muted);}
    .att-F{background:var(--teal-t);color:var(--teal-c);}
    .att-D{background:var(--violet-t);color:var(--violet-c);}
    .att-O{background:var(--serious-t);color:var(--serious-c);}
    @media(max-width:820px){.em-cal-grid{grid-template-columns:repeat(2,1fr);}}
    @media(max-width:560px){.em-cal-grid{grid-template-columns:1fr;}}
</style>
<div id="empModal">
    <div class="em-panel">
        <div class="em-head">
            <div style="flex:1;">
                <div style="font-weight:800;font-size:16px;" id="emName">Employee</div>
                <div style="font-size:12px;color:var(--text-secondary);" id="emMeta"></div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('empModal').classList.remove('show')"><i class="fas fa-times"></i> Close</button>
        </div>
        <div class="em-body">
            <div class="em-legend" id="emSummary"></div>
            <div id="emLoading" style="padding:30px;text-align:center;color:var(--muted);">Loading…</div>
            <div class="em-cal-grid" id="emCalendars"></div>
        </div>
    </div>
</div>
<script>
(function () {
    var urlTpl = @json($filter['emp_detail_url']);
    var modal  = document.getElementById('empModal');
    var CODES  = {P:'Present',L:'Late',A:'Absent',V:'Leave',H:'Half day',W:'WFH',OD:'On duty',HO:'Holiday'};
    var CLS    = {P:'att-P',L:'att-L',A:'att-A',V:'att-V',H:'att-H',W:'att-F',OD:'att-D',HO:'att-O'};
    var DOW    = ['S','M','T','W','T','F','S'];

    function open(id) {
        modal.classList.add('show');
        document.getElementById('emLoading').hidden = false;
        document.getElementById('emCalendars').innerHTML = '';
        document.getElementById('emSummary').innerHTML = '';
        document.getElementById('emName').textContent = 'Loading…';
        document.getElementById('emMeta').textContent = '';

        fetch(urlTpl.replace('__ID__', id), {headers: {'X-Requested-With': 'XMLHttpRequest'}})
            .then(function (r) { return r.json(); })
            .then(render)
            .catch(function () { document.getElementById('emLoading').textContent = 'Could not load attendance.'; });
    }

    function render(data) {
        document.getElementById('emLoading').hidden = true;
        document.getElementById('emName').textContent = data.name;
        document.getElementById('emMeta').textContent = data.code + ' · Attendance ' + data.year;

        var leg = document.getElementById('emSummary');
        Object.keys(data.summary).forEach(function (code) {
            var s = document.createElement('span');
            s.className = CLS[code] || 'att-W';
            s.textContent = (CODES[code] || code) + ': ' + data.summary[code];
            leg.appendChild(s);
        });

        var wrap = document.getElementById('emCalendars');
        data.months.forEach(function (mon) {
            var cal = document.createElement('div');
            cal.className = 'em-cal';
            var head = '<tr>' + DOW.map(function (d) { return '<th>' + d + '</th>'; }).join('') + '</tr>';
            var cells = '', col = 0, body = '';
            mon.cells.forEach(function (c) {
                if (col === 0) body += '<tr>';
                if (!c) {
                    body += '<td></td>';
                } else {
                    var title = 'Day ' + c.day + ' · ' + c.status + (c.in ? ' · In ' + c.in : '') + (c.out ? ' · Out ' + c.out : '');
                    body += '<td><span class="att-cell ' + c.class + '" title="' + title.replace(/"/g,'') + '">'
                          + '<span class="d">' + c.day + '</span>' + (c.code ? '<span>' + c.code + '</span>' : '') + '</span></td>';
                }
                col++;
                if (col === 7) { body += '</tr>'; col = 0; }
            });
            if (col !== 0) body += '</tr>';
            cal.innerHTML = '<h4>' + mon.name + '</h4><table><thead>' + head + '</thead><tbody>' + body + '</tbody></table>';
            wrap.appendChild(cal);
        });
    }

    document.addEventListener('click', function (e) {
        var link = e.target.closest('.js-emp-detail');
        if (link) { e.preventDefault(); open(link.getAttribute('data-id')); return; }
        if (e.target === modal) modal.classList.remove('show'); // click backdrop to close
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') modal.classList.remove('show'); });
})();
</script>
@endif

@push('scripts')
<script>
(function () {
    var table = document.getElementById('reportTable');
    if (!table) return;
    var headers = table.tHead.rows[0].cells;
    var tbody   = table.tBodies[0];

    // Value used for comparison: prefer a number when the cell reads as one.
    function cellValue(row, i) {
        var txt = (row.cells[i] ? row.cells[i].innerText : '').trim();
        var num = parseFloat(txt.replace(/[^0-9.\-]/g, ''));
        return (txt !== '' && !isNaN(num) && /\d/.test(txt)) ? num : txt.toLowerCase();
    }

    Array.prototype.forEach.call(headers, function (th, i) {
        if (!th.classList.contains('sortable')) return;
        th.addEventListener('click', function () {
            var rows = Array.prototype.slice.call(tbody.rows)
                .filter(function (r) { return r.cells.length === headers.length; }); // skip the "no records" row
            if (!rows.length) return;

            var asc = th.getAttribute('data-sort') !== 'asc';
            rows.sort(function (a, b) {
                var x = cellValue(a, i), y = cellValue(b, i);
                if (x < y) return asc ? -1 : 1;
                if (x > y) return asc ? 1 : -1;
                return 0;
            });
            rows.forEach(function (r) { tbody.appendChild(r); });

            Array.prototype.forEach.call(headers, function (h) {
                h.removeAttribute('data-sort');
                var ind = h.querySelector('.sort-ind');
                if (ind) { ind.textContent = '↕'; ind.style.opacity = '.35'; }
            });
            th.setAttribute('data-sort', asc ? 'asc' : 'desc');
            var ind = th.querySelector('.sort-ind');
            if (ind) { ind.textContent = asc ? '↑' : '↓'; ind.style.opacity = '1'; }
        });
    });
})();
</script>
@endpush
@endsection
