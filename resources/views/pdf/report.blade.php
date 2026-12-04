<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0e0f0c; }
        h1 { font-size: 15px; margin-bottom: 4px; }
        .meta { font-size: 10px; color: #454745; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #868685; padding: 6px; text-align: left; }
        th { background-color: #e8ebe6; font-size: 10px; text-transform: uppercase; }
    </style>
</head>
<body>
    <h1>{{ $org['name'] ?? 'SILIH' }} — {{ $title }}</h1>
    <div class="meta">{{ now()->format('d/m/Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                @foreach($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ max(1, count($headers)) }}">{{ __('common.empty_title') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
