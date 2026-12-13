<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; margin: 30px 40px; }
        .org { text-align: center; font-weight: bold; font-size: 13px; }
        .title { text-align: center; font-weight: bold; font-size: 13px; margin-top: 14px; }
        .meta { text-align: center; margin-top: 4px; }
        table.fields { width: 100%; margin-top: 18px; border-collapse: collapse; }
        table.fields td { padding: 5px 0; vertical-align: bottom; }
        table.fields td.label { width: 38%; color: #333; }
        table.fields td.value { border-bottom: 1px solid #777; }
        .signature { margin-top: 26px; }
        .section-title { margin-top: 24px; font-weight: bold; }
        .archive { margin-top: 8px; line-height: 1.7; }
        .responsible { margin-top: 26px; font-size: 9px; color: #444; }
    </style>
</head>
<body>
    <div class="org">{{ $header['org_name'] }}</div>

    <div class="title">Заявка на выдачу личного дела</div>
    <div class="meta">
        № {{ $request?->request_number ?? $emptyLine }} от
        {{ $request?->created_at?->format('d.m.Y') ?? '«___» __________ 20___ г.' }}
    </div>

    <table class="fields">
        @foreach ($lines as $line)
            <tr>
                <td class="label">{{ $line[0] }}:</td>
                <td class="value">{{ $line[1] }}</td>
            </tr>
        @endforeach
    </table>

    <div class="signature">Подпись заявителя: ______________ / ______________________ /</div>

    <div class="section-title">Отметка архива</div>
    <div class="archive">
        Выдано «____» ______________ 20____ г.<br>
        Кому: {{ $request?->applicant_lastname ?? $emptyLine }}<br>
        Подпись ответственного: ______________
    </div>

    <div class="responsible">Ответственный: {{ $header['responsible'] ?: $emptyLine }}</div>
</body>
</html>
