{{--
    Excel sheet for the Monthly Attendance (In/Out) report.

    Written as an HTML table served with an .xls filename — Excel reads this
    dialect natively, which lets the header span each day across its In and Out
    columns without pulling in a spreadsheet library. Times are emitted as text
    (mso-number-format) so 09:05 is not re-read as a fraction of a day.
--}}
<table border="1">
  <thead>
    <tr>
      <th rowspan="2">Employee ID</th>
      <th rowspan="2">Name</th>
      <th rowspan="2">Department</th>
      @foreach($days as $day)
        <th colspan="3" style="text-align:center;">{{ $day['date']->format('d M') }} ({{ $day['date']->format('D') }})</th>
      @endforeach
      <th rowspan="2">Total Present</th>
      <th rowspan="2">Total Absent</th>
      <th rowspan="2">Total Work Time</th>
    </tr>
    <tr>
      @foreach($days as $day)
        <th>In</th>
        <th>Out</th>
        <th>Hrs</th>
      @endforeach
    </tr>
  </thead>
  <tbody>
    @foreach($rows as $row)
    <tr>
      <td style="mso-number-format:'\@';">{{ $row->employee->employee_id }}</td>
      <td>{{ $row->employee->user->name ?? '' }}</td>
      <td>{{ $row->employee->departmentRef->name ?? $row->employee->department ?? '' }}</td>
      @foreach($days as $day)
        @php $cell = $row->cells[$day['day']]; @endphp
        <td style="mso-number-format:'\@';{{ !empty($cell['absent']) ? 'color:#dc2626;font-weight:bold;' : '' }}">{{ $cell['in'] ?? (!empty($cell['absent']) ? 'Absent' : '') }}</td>
        <td style="mso-number-format:'\@';">{{ $cell['out'] ?? '' }}</td>
        <td style="mso-number-format:'\@';">{{ $cell['invalid'] ? '' : ($cell['hours'] ?? '') }}</td>
      @endforeach
      <td>{{ $row->present }}</td>
      <td>{{ $row->absent }}</td>
      <td style="mso-number-format:'\@';">{{ $row->work_time }}</td>
    </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <td colspan="3"><b>Grand total — {{ $monthLabel }}</b></td>
      <td colspan="{{ $days->count() * 3 }}"></td>
      <td><b>{{ $rows->sum('present') }}</b></td>
      <td><b>{{ $rows->sum('absent') }}</b></td>
      <td style="mso-number-format:'\@';"><b>{{ $grandWorkTime }}</b></td>
    </tr>
  </tfoot>
</table>
