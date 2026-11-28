<?php
/**
 * Web Risk Analyzer
 * Main interface
 *
 * File: index.php
 */

declare(strict_types=1);

session_start();

require_once __DIR__ . '/config.php';

require_once __DIR__ . '/src/HttpClient.php';
require_once __DIR__ . '/src/HtmlParser.php';
require_once __DIR__ . '/src/UserAgentTester.php';
require_once __DIR__ . '/src/RedirectAnalyzer.php';
require_once __DIR__ . '/src/RiskAnalyzer.php';
require_once __DIR__ . '/src/ReportBuilder.php';


use Analyzer\HttpClient;
use Analyzer\HtmlParser;
use Analyzer\UserAgentTester;
use Analyzer\RedirectAnalyzer;
use Analyzer\RiskAnalyzer;
use Analyzer\ReportBuilder;


$result = null;
$error  = null;


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $url = trim($_POST['url'] ?? '');

    if (!$url) {
        $error = "Введите URL";
    }

    elseif (!filter_var($url, FILTER_VALIDATE_URL)) {
        $error = "Некорректный URL";
    }

    else {

        try {

            /*
             * HTTP загрузка
             */
            $client = new HttpClient();

            $response = $client->request($url);


            /*
             * HTML анализ
             */
            $parser = new HtmlParser();

            $htmlData = $parser->analyze(
                $response['body'] ?? ''
            );


            /*
             * Проверка User-Agent
             */
            $uaTester = new UserAgentTester();

            $userAgentData = $uaTester->test($url);


            /*
             * Анализ редиректов
             */
            $redirectAnalyzer = new RedirectAnalyzer();

            $redirectData = $redirectAnalyzer->analyze($url);


            /*
             * Оценка риска
             */
            $riskAnalyzer = new RiskAnalyzer();

            $riskData = $riskAnalyzer->calculate([
                'http' => $response,
                'html' => $htmlData,
                'ua'   => $userAgentData,
                'redirects' => $redirectData
            ]);


            /*
             * Создание отчёта
             */
            $report = new ReportBuilder();

            $result = $report->build([
                'url' => $url,
                'http' => $response,
                'html' => $htmlData,
                'ua' => $userAgentData,
                'redirects' => $redirectData,
                'risk' => $riskData
            ]);


        } catch (Throwable $e) {

            $error = $e->getMessage();

        }

    }

}

?>
<!DOCTYPE html>
<html lang="ru">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
Web Risk Analyzer
</title>


<link rel="stylesheet"
      href="assets/style.css">

</head>


<body>


<div class="container">


<header>

<h1>
🔎 Web Risk Analyzer
</h1>

<p>
Комплексный анализ сайта: безопасность, редиректы,
HTML, User-Agent и потенциальные риски
</p>

</header>



<section class="card">


<form method="POST">


<label>
Введите URL сайта
</label>


<input
type="url"
name="url"
placeholder="https://example.com"
required
>


<button type="submit">
Запустить анализ
</button>


</form>


</section>




<?php if ($error): ?>

<section class="card error">

<h3>
Ошибка
</h3>

<p>
<?=htmlspecialchars($error)?>
</p>

</section>

<?php endif; ?>





<?php if ($result): ?>


<section class="card">


<h2>
Результат анализа
</h2>


<div class="result">


<pre>
<?=htmlspecialchars(
    json_encode(
        $result,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE
    )
)?>
</pre>


</div>


</section>


<?php endif; ?>





<footer>

Web Risk Analyzer © <?=date('Y')?>

</footer>



</div>



<script src="assets/app.js"></script>


</body>

</html>