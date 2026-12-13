<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
        .header { text-align: center; margin-bottom: 12px; }
        .org { font-size: 14px; font-weight: bold; }
        .title { font-size: 12px; font-weight: bold; margin-top: 4px; }
        .meta { margin-top: 4px; color: #444; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 3px 4px; text-align: left; vertical-align: top; }
        th { background: #eef2f7; }
        .footer { margin-top: 16px; }
    </style>
</head>
<body>
    <div class="header">
        @if (!empty($logo))
            <div style="margin-bottom:6px"><img src="{{ $logo }}" style="max-height:56px"></div>
        @endif
        <div class="org">{{ $header['org_name'] }}</div>
        <div class="title">{{ $title }}</div>
        <div class="meta">{{ implode(' · ', $meta) }}</div>
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($columns as $column)
                    <th>{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @foreach ($row as $value)
                        <td>{{ $value }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">Ответственный: {{ $header['responsible'] ?: '________________' }}</div>
</body>
</html>
