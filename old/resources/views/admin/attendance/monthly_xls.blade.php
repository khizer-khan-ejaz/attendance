{{--
    Excel copy of the Monthly Attendance calendar.

    HTML-table dialect served as .xls — Excel reads it natively, so the day
    header and totals survive without a spreadsheet library. Codes match the
    on-screen legend (P/L/A/V/H/W/OD/HO), and a legend row is repeated at the
    bottom because the sheet leaves the page behind.
--}}
@php $subTotals = ['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'leave' => 'Leave', 'half_day' => 'Half Day']; @endphp
<table border="1">
  <thead>
    <tr>
      <th colspan="{{ $daysInMonth + 8 }}" style="text-align:left;">Monthly Attendance — {{ $monthLabel }}</th>
    </tr>
    <tr>
      <th>Employee ID</th>
      <th>Name</th>
      <th>Department</th>
      @for($d = 1; $d <= $daysInMonth; $d++)
        @php $date = \Carbon\Carbon::create($year, $month, $d); @endphp
        <th style="text-align:center;">{{ $date->format('d') }}<br>{{ $date->format('D') }}</th>
      @endfor
      @foreach($subTotals as $label)<th>{{ $label }}</th>@endforeach
    </tr>
  </thead>
  <tbody>
    @foreach($grid as $row)
    <tr>
      <td style="mso-number-format:'\@';">{{ $row->employee->employee_id }}</td>
      <td>{{ $row->employee->user->name ?? '' }}</td>
      <td>{{ $row->employee->departmentRef->name ?? $row->employee->department ?? '' }}</td>
      @for($d = 1; $d <= $daysInMonth; $d++)
        <td style="text-align:center;mso-number-format:'\@';">{{ $row->days[$d]['label'] }}</td>
      @endfor
      @foreach($subTotals as $key => $label)<td>{{ $row->totals[$key] }}</td>@endforeach
    </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <td colspan="{{ $daysInMonth + 3 }}" style="text-align:right;"><b>Total ({{ $grid->count() }} employees)</b></td>
      @foreach($subTotals as $key => $label)<td><b>{{ $grid->sum(fn($r) => $r->totals[$key]) }}</b></td>@endforeach
    </tr>
    <tr><td colspan="{{ $daysInMonth + 8 }}"></td></tr>
    <tr>
      <td colspan="{{ $daysInMonth + 8 }}" style="text-align:left;">
        Legend — P Present &nbsp; L Late &nbsp; A Absent &nbsp; V Leave &nbsp; H Half Day &nbsp; W WFH &nbsp; OD On Duty &nbsp; HO Holiday &nbsp; - Week Off
      </td>
    </tr>
  </tfoot>
</table>
