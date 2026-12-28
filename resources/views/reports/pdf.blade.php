<!doctype html>
<html><head><meta charset="utf-8"><title>{{ $title }}</title>
<style>body{font-family:DejaVu Sans,sans-serif;font-size:9px;color:#1f2937}h1{font-size:15px;color:#1e3a8a;margin:0}table{width:100%;border-collapse:collapse;margin-top:10px}th{background:#1e3a8a;color:#fff;text-align:left}th,td{padding:4px 5px;border:1px solid #d5dbe6}</style></head>
<body><h1>SEAS: {{ $title }}</h1><div>Created {{ now()->format('d/m/Y H:i') }}, {{ $rows->count() }} rows</div>
<table><thead><tr>@foreach ($columns as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
<tbody>@forelse ($rows as $row)<tr>@foreach ($row as $v)<td>{{ $v ?? '-' }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($columns) }}">No records match these filters.</td></tr>@endforelse</tbody></table></body></html>
