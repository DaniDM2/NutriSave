<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $householdName }}</title>
    <style>
        @page {
            margin: 16mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1c1917;
        }

        h1 {
            font-size: 18px;
            margin: 0;
        }

        h2 {
            font-size: 14px;
            margin: 16px 0 0;
        }

        h3 {
            font-size: 12px;
            margin: 10px 0 0;
        }

        p {
            margin: 4px 0 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }

        th,
        td {
            border: 1px solid #d6d3d1;
            padding: 4px 6px;
            text-align: left;
        }

        th {
            background: #f5f5f4;
        }

        .disclaimer {
            margin-top: 18px;
            font-size: 9px;
            color: #57534e;
        }
    </style>
</head>
<body>
    <h1>{{ $householdName }}</h1>
    <p>Plan de {{ $durationDays }} días</p>

    @foreach ($days as $day)
        <h2>{{ $day['label'] }}</h2>
        @foreach ($day['meals'] as $meal)
            <h3>{{ $meal['label'] }}</h3>
            <table>
                <thead>
                    <tr>
                        <th>Alimento</th>
                        @foreach ($members as $member)
                            <th>{{ $member['name'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($meal['rows'] as $row)
                        <tr>
                            <td>{{ $row['food'] }}</td>
                            @foreach ($row['grams'] as $grams)
                                <td>{{ $grams === null ? '' : $grams.' g' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    @endforeach

    <p class="disclaimer">Este plan no es consejo médico.</p>
</body>
</html>
