<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VoteController extends Controller
{
    /**
     * Показать форму голосования
     */
    public function index()
    {
        // Создаем таблицы при первом запуске
        $this->ensureTablesExist();
        
        if (view()->exists('index')) {
            return view('index');
        }
        
        return response($this->getIndexHtml())->header('Content-Type', 'text/html');
    }

    /**
     * Обработать голосование и показать результаты
     */
    public function vote(Request $request)
    {
        $validated = $request->validate([
            'ptype' => 'required|array|min:1',
            'ptype.*' => 'string|in:debian,Fedora,Arch,Ubuntu,openSUSE'
        ]);

        $selectedDistros = $validated['ptype'];
        
        try {
            DB::beginTransaction();
            
            // Создаем запись в Votes
            $votesId = DB::table('Votes')->insertGetId([
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            // Добавляем выбранные дистрибутивы в Items
            foreach ($selectedDistros as $distro) {
                DB::table('Items')->insert([
                    'Title' => $distro,
                    'Votes_ID' => $votesId,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
            
            DB::commit();
            
            session(['last_vote' => $selectedDistros]);
            
            return redirect('/results')->with('success', 'Ваш голос учтен!');
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Vote error: ' . $e->getMessage());
            return redirect('/')->with('error', 'Произошла ошибка: ' . $e->getMessage());
        }
    }

    /**
     * Показать результаты голосования
     */
    public function results()
    {
        try {
            $this->ensureTablesExist();
            
            // Получаем агрегированные данные
            $results = DB::table('Items')
                ->select('Title', DB::raw('COUNT(Votes_ID) as CountID'))
                ->groupBy('Title')
                ->orderBy('CountID', 'desc')
                ->get();
            
            $totalVotes = DB::table('Items')->count();
            
            // Получаем максимальное количество голосов для масштабирования графика
            $maxVotes = $results->max('CountID') ?: 1;
            
            $lastVote = session('last_vote', []);
            $message = !empty($lastVote) ? end($lastVote) . "i" : "Результаты голосования";
            
            // Проверяем, доступно ли расширение GD
            $useGD = extension_loaded('gd');
            
            if ($useGD && !empty($results) && $totalVotes > 0) {
                // Используем GD для создания графика
                $chartImage = $this->makePlotBase64($results->pluck('Title')->toArray(), $results->pluck('CountID')->toArray());
            } else {
                // Используем CSS график
                $chartImage = null;
            }
            
            if (view()->exists('results')) {
                return view('results', [
                    'chartImage' => $chartImage,
                    'message' => $message,
                    'results' => $results,
                    'totalVotes' => $totalVotes,
                    'maxVotes' => $maxVotes,
                    'useGD' => $useGD
                ]);
            }
            
            return response($this->getResultsHtml($chartImage, $message, $results, $totalVotes, $maxVotes, $useGD))
                ->header('Content-Type', 'text/html');
                
        } catch (\Exception $e) {
            Log::error('Results error: ' . $e->getMessage());
            return redirect('/')->with('error', 'Ошибка при загрузке результатов: ' . $e->getMessage());
        }
    }

    /**
     * Проверка существования таблиц и их создание при необходимости
     */
    private function ensureTablesExist()
    {
        try {
            $schema = DB::getSchemaBuilder();
            
            if (!$schema->hasTable('Votes')) {
                DB::statement('CREATE TABLE "Votes" (
                    "ID" INTEGER PRIMARY KEY AUTOINCREMENT,
                    "created_at" DATETIME,
                    "updated_at" DATETIME
                )');
            }
            
            if (!$schema->hasTable('Items')) {
                DB::statement('CREATE TABLE "Items" (
                    "ID" INTEGER PRIMARY KEY AUTOINCREMENT,
                    "Title" TEXT NOT NULL,
                    "Votes_ID" INTEGER NOT NULL,
                    "created_at" DATETIME,
                    "updated_at" DATETIME
                )');
            }
            
            // Проверяем, есть ли нужные столбцы в таблице Items
            $columns = $schema->getColumnListing('Items');
            if (!in_array('Votes_ID', $columns)) {
                DB::statement('DROP TABLE IF EXISTS Items');
                DB::statement('CREATE TABLE "Items" (
                    "ID" INTEGER PRIMARY KEY AUTOINCREMENT,
                    "Title" TEXT NOT NULL,
                    "Votes_ID" INTEGER NOT NULL,
                    "created_at" DATETIME,
                    "updated_at" DATETIME
                )');
            }
        } catch (\Exception $e) {
            // Если таблицы не существуют, игнорируем ошибку
            Log::warning('Table check error: ' . $e->getMessage());
        }
    }

    /**
     * Генерация графика в base64 с использованием GD
     */
    private function makePlotBase64(array $dataX, array $dataY): string
    {
        if (!extension_loaded('gd')) {
            return "";
        }
        
        $width = 600;
        $height = 400;
        $pad = 50;

        $im = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($im, 255, 255, 255);
        $bar = imagecolorallocate($im, 70, 130, 180);
        $txt = imagecolorallocate($im, 0, 0, 0);
        $grid = imagecolorallocate($im, 200, 200, 200);
        
        imagefill($im, 0, 0, $bg);
        
        // Рисуем сетку
        for ($i = 0; $i <= 5; $i++) {
            $y = $height - $pad - ($i * ($height - 2 * $pad) / 5);
            imageline($im, $pad, $y, $width - $pad, $y, $grid);
        }

        if (empty($dataX)) {
            $text = "Net dannyh";
            imagestring($im, 4, $width/2 - 60, $height/2 - 10, $text, $txt);
            ob_start(); 
            imagepng($im); 
            imagedestroy($im);
            return "data:image/png;base64," . base64_encode(ob_get_clean());
        }

        $maxVal = max($dataY) ?: 1;
        $n = count($dataX);
        $barW = ($width - 2 * $pad) / $n;

        for ($i = 0; $i < $n; $i++) {
            $h = ($dataY[$i] / $maxVal) * ($height - 2 * $pad - 20);
            $x1 = $pad + $i * $barW + 5;
            $y1 = $height - $pad - $h;
            $x2 = $x1 + $barW - 10;
            $y2 = $height - $pad;

            imagefilledrectangle($im, $x1, $y1, $x2, $y2, $bar);
            imagerectangle($im, $x1, $y1, $x2, $y2, $txt);
            imagestring($im, 2, $x1 + 5, $y2 + 5, $dataX[$i], $txt);
            imagestring($im, 2, $x1 + ($x2 - $x1)/2 - 10, $y1 - 15, (string)$dataY[$i], $txt);
        }

        imagestring($im, 4, $width/2 - 80, 20, "Linux distibutivy", $txt);
        imagestring($im, 3, 10, $height/2, "Golosov", $txt);
        imagestring($im, 3, $width/2 - 40, $height - 10, "Distibutivy", $txt);

        ob_start();
        imagepng($im);
        imagedestroy($im);
        $imgData = ob_get_clean();

        return "data:image/png;base64," . base64_encode($imgData);
    }

    /**
     * Возвращает HTML главной страницы
     */
    private function getIndexHtml()
    {
        $flashMessages = '';
        if (session('success')) {
            $flashMessages .= '<div class="alert-success">' . htmlspecialchars(session('success')) . '</div>';
        }
        if (session('error')) {
            $flashMessages .= '<div class="alert-error">' . htmlspecialchars(session('error')) . '</div>';
        }
        
        return '<!DOCTYPE HTML>
        <html>
        <head>
            <title>Анкета любителей GNU/LINUX</title>
            <meta charset="utf-8">
            <style>
                *{
                    box-sizing: border-box;
                    margin: 0px;
                    padding: 0px;
                }
                .container{
                    display:flex;
                    width:100vw;
                    min-height:100vh;
                    border: 2px solid black;
                    flex-direction:column;
                    align-items: center;
                    justify-content:space-around;
                }
                .header{
                    width:90%;
                    height: fit-content;
                    min-height:20%;
                    border: 10px double blue;
                    margin: 20px 0;
                }
                .wrap{
                    width: 95%;
                    height: fit-content;
                    min-height: 70%;
                    border: 2px solid red;
                    display: flex;
                    flex-direction:row;
                    justify-content: flex-end;
                    align-items: center;
                    flex-wrap: wrap;
                }
                .footer{
                    width: 90%;
                    height: fit-content;
                    min-height: 10%;
                    border: 2px solid blue;
                    text-align:right;
                    margin: 20px 0;
                }
                .anketa{
                    display: flex;
                    width: 30%;
                    height: fit-content;
                    min-height: 100%;
                    border: 2px solid blue;
                    padding: 20px;
                    flex-direction: column;
                    background: rgba(255,255,255,0.9);
                }
                .mybutton{
                    text-decoration: none;
                    margin: 10px;
                    padding: 10px;
                    border: 2px solid blue;
                    display: inline-block;
                    background: #f0f0f0;
                    color: #000;
                    cursor: pointer;
                }
                .mybutton:hover{
                    background: #ddd;
                }
                .menu_bar{
                    width: 70%;
                    height: 100%;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-around;
                    border: 2px solid green;
                    margin-right: 15px;
                    padding: 20px;
                }
                .menu_with_image{
                    width:90%;
                    border: 4px solid blue;
                    display:flex;
                    gap: 20px;
                    padding: 10px;
                    flex-wrap: wrap;
                }
                .menu_with_image img{
                    max-width: 100px;
                    height: auto;
                }
                .menu_with_button{
                    border: 2px solid blue;
                    height:30%;
                    width:70%;
                    margin:20px;
                    padding:30px;
                }
                .background{
                    background-image:url("https://abrakadabra.fun/uploads/posts/2022-03/1646801364_2-abrakadabra-fun-p-oboi-linuks-na-rabochii-stol-2.png");
                    background-size: cover;
                    background-attachment: fixed;
                }
                .alert-success{
                    background: #d4edda;
                    color: #155724;
                    padding: 10px;
                    margin: 10px;
                    border-radius: 5px;
                    text-align: center;
                    border: 1px solid #c3e6cb;
                }
                .alert-error{
                    background: #f8d7da;
                    color: #721c24;
                    padding: 10px;
                    margin: 10px;
                    border-radius: 5px;
                    text-align: center;
                    border: 1px solid #f5c6cb;
                }
                label{
                    display: block;
                    margin: 10px 0;
                    cursor: pointer;
                }
                input[type="checkbox"]{
                    margin-left: 10px;
                }
                h1, h2 {
                    text-align: center;
                }
                @media (max-width: 768px) {
                    .wrap {
                        flex-direction: column;
                    }
                    .menu_bar, .anketa {
                        width: 90%;
                        margin: 10px auto;
                    }
                }
            </style>
        </head>
        <body class="background">
            <div class="container">
                ' . $flashMessages . '
                
                <div class="header">
                    <h1 style="text-align:center;">Анкета любителей GNU/LINUX</h1>
                    <br>
                </div>
                
                <div class="wrap">
                    <div class="menu_bar">
                        <div class="menu_with_image">
                            <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTZABTdWERQzNBXzB5Tr4LHCjnoIKdpeW_1-Q&s" alt="hat">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/1/13/Arch_Linux_%22Crystal%22_icon.svg/250px-Arch_Linux_%22Crystal%22_icon.svg.png" width="100" height="100" alt="arch">
                        </div>
                        <div class="menu_with_button">
                            <a class="mybutton" href="/">На главную</a>
                            <a class="mybutton" href="/results">Результаты</a>
                        </div>
                    </div>
                    
                    <div class="anketa">
                        <h2>Какой дистрибутив вам больше нравится</h2>
                        <form action="/vote" method="POST">
                            <input type="hidden" name="_token" value="' . csrf_token() . '">
                            <label>Debian
                                <input type="checkbox" name="ptype[]" value="debian">
                            </label>
                            <label>Fedora
                                <input type="checkbox" name="ptype[]" value="Fedora">
                            </label>
                            <label>Arch
                                <input type="checkbox" name="ptype[]" value="Arch">
                            </label>
                            <label>Ubuntu
                                <input type="checkbox" name="ptype[]" value="Ubuntu">
                            </label>
                            <label>openSUSE
                                <input type="checkbox" name="ptype[]" value="openSUSE">
                            </label>
                            <br>
                            <button type="submit" class="mybutton">Проголосовать</button>
                        </form>
                    </div>
                </div>
                
                <div class="footer">
                    <h3>HELLO FROM FOOTER</h3>
                </div>
            </div>
        </body>
        </html>';
    }

    /**
     * Возвращает HTML страницы результатов с CSS графиком
     */
    private function getResultsHtml($chartImage, $message, $results, $totalVotes, $maxVotes, $useGD)
    {
        $statsHtml = '<table class="stats-table">
            <thead>
                <tr><th>Дистрибутив</th><th>Количество голосов</th><th>Процент</th><th>График</th></tr>
            </thead>
            <tbody>';
        
        foreach ($results as $result) {
            $percent = $totalVotes > 0 ? number_format(($result->CountID / $totalVotes) * 100, 1) : 0;
            $barWidth = $maxVotes > 0 ? ($result->CountID / $maxVotes) * 100 : 0;
            
            $statsHtml .= '<tr>
                <td>' . htmlspecialchars($result->Title) . '</td>
                <td>' . $result->CountID . '</td>
                <td>' . $percent . '%</td>
                <td style="width: 200px;">
                    <div style="background: #e0e0e0; height: 20px; border-radius: 10px; overflow: hidden;">
                        <div style="background: #007bff; width: ' . $barWidth . '%; height: 100%;"></div>
                    </div>
                </td>
            </tr>';
        }
        
        $statsHtml .= '</tbody>
            </table>
            <div class="total">Всего голосов: ' . $totalVotes . '</div>';
        
        $chartHtml = '';
        if ($useGD && $chartImage) {
            $chartHtml = '<div class="chart-container">
                <h3>График голосования (GD)</h3>
                <img src="' . $chartImage . '" alt="График голосования">
            </div>';
        } else {
            // CSS график
            $chartHtml = '<div class="chart-container">
                <h3>График голосования</h3>
                <div class="css-chart">
                    <canvas id="voteChart" width="600" height="400" style="max-width:100%; height:auto;"></canvas>
                </div>
            </div>';
            
            // Подготавливаем данные для JavaScript графика
            $chartData = [];
            foreach ($results as $result) {
                $chartData[] = [
                    'label' => $result->Title,
                    'value' => $result->CountID
                ];
            }
            $chartDataJson = json_encode($chartData);
            
            $chartHtml .= '<script>
                document.addEventListener("DOMContentLoaded", function() {
                    const data = ' . $chartDataJson . ';
                    const maxValue = ' . $maxVotes . ';
                    const canvas = document.getElementById("voteChart");
                    if (!canvas) return;
                    const ctx = canvas.getContext("2d");
                    
                    canvas.width = 600;
                    canvas.height = 400;
                    
                    const width = canvas.width;
                    const height = canvas.height;
                    const padding = 50;
                    
                    ctx.fillStyle = "#fff";
                    ctx.fillRect(0, 0, width, height);
                    
                    ctx.strokeStyle = "#ccc";
                    ctx.beginPath();
                    for (let i = 0; i <= 5; i++) {
                        let y = height - padding - (i * (height - 2 * padding) / 5);
                        ctx.moveTo(padding, y);
                        ctx.lineTo(width - padding, y);
                        ctx.stroke();
                    }
                    
                    if (data.length === 0) {
                        ctx.fillStyle = "#000";
                        ctx.font = "16px Arial";
                        ctx.fillText("Нет данных", width/2 - 50, height/2);
                        return;
                    }
                    
                    const barWidth = (width - 2 * padding) / data.length;
                    
                    for (let i = 0; i < data.length; i++) {
                        const barHeight = (data[i].value / maxValue) * (height - 2 * padding - 20);
                        const x = padding + i * barWidth + 5;
                        const y = height - padding - barHeight;
                        const barW = barWidth - 10;
                        
                        ctx.fillStyle = "#4682B4";
                        ctx.fillRect(x, y, barW, barHeight);
                        ctx.strokeStyle = "#000";
                        ctx.strokeRect(x, y, barW, barHeight);
                        
                        ctx.fillStyle = "#000";
                        ctx.font = "12px Arial";
                        ctx.fillText(data[i].label, x + 5, height - padding + 15);
                        ctx.fillText(data[i].value, x + barW/2 - 10, y - 5);
                    }
                    
                    ctx.fillStyle = "#000";
                    ctx.font = "14px Arial";
                    ctx.fillText("Дистрибутивы", width/2 - 50, height - 10);
                    ctx.save();
                    ctx.translate(15, height/2);
                    ctx.rotate(-Math.PI/2);
                    ctx.fillText("Количество голосов", -50, 0);
                    ctx.restore();
                    ctx.fillText("Linux дистрибутивы", width/2 - 60, 25);
                });
            </script>';
        }
        
        return '<!DOCTYPE html>
        <html lang="ru">
        <head>
            <meta charset="UTF-8">
            <title>Результаты голосования</title>
            <style>
                * { box-sizing: border-box; }
                body { font-family: sans-serif; background: #f5f5f5; padding: 20px; margin: 0; }
                .container { max-width: 1200px; margin: 0 auto; background: white; border-radius: 10px; padding: 30px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
                h1 { text-align: center; color: #333; margin-bottom: 30px; }
                .chart-container { text-align: center; margin: 30px 0; padding: 20px; background: #f9f9f9; border-radius: 10px; }
                img { max-width: 100%; border: 1px solid #ccc; padding: 10px; background: #fff; border-radius: 5px; height: auto; }
                .stats { margin: 30px 0; padding: 20px; background: #e9ecef; border-radius: 10px; }
                .stats h3 { margin-top: 0; color: #495057; }
                .stats-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                .stats-table th, .stats-table td { padding: 12px; text-align: left; border-bottom: 1px solid #dee2e6; }
                .stats-table th { background: #007bff; color: white; font-weight: bold; }
                .stats-table tr:hover { background: #f8f9fa; }
                .total { margin-top: 20px; font-size: 1.1em; font-weight: bold; color: #28a745; text-align: right; }
                .button { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; transition: background 0.3s; }
                .button:hover { background: #0056b3; }
                .back-link { text-align: center; margin-top: 30px; }
                canvas { border: 1px solid #ccc; background: white; }
                @media (max-width: 768px) {
                    .container { padding: 15px; }
                    .stats-table th, .stats-table td { padding: 8px; font-size: 14px; }
                }
            </style>
        </head>
        <body>
            <div class="container">
                <h1>' . htmlspecialchars($message) . '</h1>
                ' . $chartHtml . '
                <div class="stats">
                    <h3>Статистика голосования</h3>
                    ' . $statsHtml . '
                </div>
                <div class="back-link">
                    <a href="/" class="button">← Вернуться к анкете</a>
                </div>
            </div>
        </body>
        </html>';
    }
}