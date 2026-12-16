<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $householdName }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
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
            vertical-align: top;
        }

        th {
            background: #f5f5f4;
        }

        .meal {
            width: 22mm;
        }

        .food {
            font-weight: bold;
            margin: 6px 0 0;
        }

        .portion {
            margin: 0;
        }
    </style>
</head>
<body>
    <h1>{{ $householdName }}</h1>
    <p>Plan de {{ $durationDays }} días</p>

    @foreach ($table->weeks as $week)
        @if ($week->title !== null)
            <h2>{{ $week->title }}</h2>
        @endif
        <table>
            <thead>
                <tr>
                    <th class="meal"></th>
                    @foreach ($week->days as $day)
                        <th>{{ $day }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($week->meals as $meal)
                    <tr>
                        <th class="meal">{{ $meal->label }}</th>
                        @foreach ($meal->cells as $foods)
                            <td>
                                @foreach ($foods as $food)
                                    <p class="food">{{ $food->name }}</p>
                                    @foreach ($food->portions as $portion)
                                        <p class="portion">{{ $portion }}</p>
                                    @endforeach
                                @endforeach
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

</body>
</html>
