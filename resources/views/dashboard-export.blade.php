<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
body { font: 10pt "DejaVu Sans", sans-serif; color: #183a2d }
h1 { font-size: 18pt }
p { font-size: 9pt }
table { border-collapse:collapse; width:100%; table-layout:fixed }
th,td { padding:6px; text-align:left; overflow-wrap:break-word; font-size:8pt; border-bottom:1px solid #dae4dc }
th { background:#123d2a; color:white }
tr:nth-child(even) { background:#f2f7f3 }
.number { text-align:right }
</style>
</head>
<body>
<h1>{{ $title }}</h1>
<p>{{ $scope }}</p>
<p>{{ $warning }}</p>
<table>
<thead><tr>@foreach ($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
<tbody>
@forelse ($rows as $values)
<tr>
@foreach ($values as $value)
<td @class(['number'=>is_float($value)])>{{ is_float($value) ? number_format($value,2,',','.') : ($value ?? '—') }}</td>
@endforeach
</tr>
@empty
<tr><td colspan="{{ count($headings) }}">Tidak ada data pada pilihan ini.</td></tr>
@endforelse
</tbody>
</table>
</body>
</html>
