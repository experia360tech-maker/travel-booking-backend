<!doctype html>
<html lang="en"><head><meta charset="utf-8">
<style>
body{font:12px Helvetica;color:#171a45}table{border-collapse:collapse;width:100%}
td{padding:10px;border-bottom:1px solid #ddd;text-align:right}td:first-child{text-align:left}
thead{background:#171a45;color:white}h1{border-bottom:4px solid #ffd166;padding-bottom:12px}
</style></head><body>
<h1>Wayline &nbsp; / &nbsp; {{ ucfirst($period) }} bookings</h1>
<p>Generated {{ now('Asia/Kolkata')->format('d M Y H:i') }} IST. The latest period is in progress.</p>
<table>
@foreach($rows as $row)
@if($loop->first)<thead>@endif
<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
@if($loop->first)</thead>@endif
@endforeach
</table>
<p>Local demo reservations grouped by creation date. Cancelled amounts are excluded from reserved value. Payments and refunds are not tracked.</p>
</body></html>
