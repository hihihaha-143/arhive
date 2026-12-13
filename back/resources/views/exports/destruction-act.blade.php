<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        .header { text-align: center; margin-bottom: 14px; }
        .org { font-size: 14px; font-weight: bold; }
        .title { font-size: 13px; font-weight: bold; margin-top: 6px; }
        .meta { margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 3px 4px; text-align: left; }
        th { background: #eef2f7; }
        .footer { margin-top: 18px; line-height: 1.8; }
    </style>
</head>
<body>
    <div class="header">
        <div class="org">{{ $header['org_name'] }}</div>
        <div class="title">Акт об уничтожении дел</div>
        <div class="meta">№ {{ $act->act_number }} от {{ $act->act_date?->format('d.m.Y') }}</div>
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

    <div class="footer">
        Всего уничтожено: {{ count($rows) }} ед. хранения.<br>
        Ответственный: {{ $header['responsible'] ?: '________________' }}<br>
        Подпись: ______________ &nbsp;&nbsp; Дата: {{ $header['date'] }}
    </div>
</body>
</html>
