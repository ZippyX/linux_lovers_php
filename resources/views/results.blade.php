<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Результаты голосования</title>
    <style>
        *{
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }
        .chart-container {
            text-align: center;
            margin: 30px 0;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 10px;
        }
        img {
            max-width: 100%;
            border: 1px solid #ccc;
            padding: 10px;
            background: #fff;
            border-radius: 5px;
        }
        .stats {
            margin: 30px 0;
            padding: 20px;
            background: #e9ecef;
            border-radius: 10px;
        }
        .stats h3 {
            margin-bottom: 15px;
            color: #495057;
        }
        .stats-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .stats-table th,
        .stats-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        .stats-table th {
            background: #007bff;
            color: white;
            font-weight: bold;
        }
        .stats-table tr:hover {
            background: #f8f9fa;
        }
        .total {
            margin-top: 15px;
            font-size: 1.1em;
            font-weight: bold;
            color: #28a745;
        }
        .button {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .button:hover {
            background: #0056b3;
        }
        .back-link {
            text-align: center;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>{{ htmlspecialchars($message) }}</h1>
        
        <div class="chart-container">
            <img src="{{ $chartImage }}" alt="График голосования">
        </div>
        
        <div class="stats">
            <h3>Статистика голосования</h3>
            <table class="stats-table">
                <thead>
                    <tr>
                        <th>Дистрибутив</th>
                        <th>Количество голосов</th>
                        <th>Процент</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($results as $result)
                        <tr>
                            <td>{{ $result->Title }}</td>
                            <td>{{ $result->CountID }}</td>
                            <td>
                                @if($totalVotes > 0)
                                    {{ number_format(($result->CountID / $totalVotes) * 100, 1) }}%
                                @else
                                    0%
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="total">
                Всего голосов: {{ $totalVotes }}
            </div>
        </div>
        
        <div class="back-link">
            <a href="{{ route('home') }}" class="button">← Вернуться к анкете</a>
        </div>
    </div>
</body>
</html>