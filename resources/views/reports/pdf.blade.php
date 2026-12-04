<html>
<head>
<style>
    body { font-family: dejavusans; font-size: 9pt; color: #222; }
    h1 { font-size: 15pt; margin: 0 0 2px 0; }
    p.meta { color: #666; margin: 0 0 10px 0; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #4f46e5; color: #fff; padding: 5px; text-align: {{ $rtl ? 'right' : 'left' }}; }
    td { padding: 4px 5px; border-bottom: 0.5pt solid #ddd; text-align: {{ $rtl ? 'right' : 'left' }}; }
    tr.foot td { font-weight: bold; border-top: 1pt solid #333; background: #f3f4f6; }
</style>
</head>
<body>
<h1>{{ $report['title'] }}</h1>
<p class="meta">{{ config('app.name') }} · {{ now()->format('Y-m-d H:i') }}</p>
<table>
    <thead><tr>@foreach ($report['headings'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
        @foreach ($report['rows'] as $row)<tr>@foreach ($row as $c)<td>{{ $c }}</td>@endforeach</tr>@endforeach
        @if ($report['footer'])<tr class="foot">@foreach ($report['footer'] as $c)<td>{{ $c }}</td>@endforeach</tr>@endif
    </tbody>
</table>
</body>
</html>
