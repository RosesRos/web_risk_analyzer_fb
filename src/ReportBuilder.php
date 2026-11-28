<?php
/**
 * Web Risk Analyzer
 *
 * Report Builder
 *
 * File: src/ReportBuilder.php
 */

declare(strict_types=1);


namespace Analyzer;


class ReportBuilder
{


    /**
     * Создание отчёта
     */
    public function build(
        array $data
    ): array {


        $report = [

            'generated' =>
                date(
                    'Y-m-d H:i:s'
                ),


            'target' =>
                $data['url']
                ??
                null,


            'risk' =>
                $data['risk']
                ??
                [],


            'http' =>
                $data['http']
                ??
                [],


            'html' =>
                $data['html']
                ??
                [],


            'user_agents' =>
                $data['ua']
                ??
                [],


            'redirects' =>
                $data['redirects']
                ??
                []

        ];



        $this->saveHtmlReport(
            $report
        );



        return $report;

    }









    /**
     * Сохранение HTML отчёта
     */
    private function saveHtmlReport(
        array $report
    ): void {


        if (
            !defined(
                'REPORT_DIRECTORY'
            )
        ) {


            return;

        }



        $directory =
            REPORT_DIRECTORY;



        if (
            !is_dir(
                $directory
            )
        ) {


            mkdir(
                $directory,
                0755,
                true
            );

        }





        $filename =
            'report_'
            .
            date('Ymd_His')
            .
            '.html';




        $file =
            $directory
            .
            $filename;




        $html =
            $this->generateHtml(
                $report
            );



        file_put_contents(
            $file,
            $html
        );


    }









    /**
     * Генерация HTML страницы отчёта
     */
    private function generateHtml(
        array $report
    ): string {


        $risk =
            $report['risk']
            ??
            [];



        $issues =
            $risk['issues']
            ??
            [];



        $issuesHtml = '';



        foreach ($issues as $issue) {


            $issuesHtml .=

                '<li>'
                .
                htmlspecialchars(
                    $issue['message']
                    ??
                    ''
                )
                .
                '</li>';

        }






        return
        '<!DOCTYPE html>

<html lang="ru">

<head>

<meta charset="UTF-8">

<title>
Web Risk Report
</title>


<style>

body {

font-family: Arial;
background:#f5f5f5;
padding:30px;

}


.card {

background:white;
padding:20px;
margin-bottom:20px;
border-radius:10px;

}


.low {

color:green;

}


.medium {

color:orange;

}


.high {

color:red;

}


</style>


</head>


<body>


<div class="card">

<h1>
Web Risk Analyzer Report
</h1>


<p>
Дата:
'
.
htmlspecialchars(
    $report['generated']
)
.
'</p>


<p>
URL:
'
.
htmlspecialchars(
    $report['target']
)
.
'</p>


</div>





<div class="card">


<h2>
Risk
</h2>


<h3 class="'
.
strtolower(
    $risk['level']
    ??
    'unknown'
)
.
'">

'
.
htmlspecialchars(
    $risk['level']
    ??
    'UNKNOWN'
)
.
'

(
'
.
($risk['score'] ?? 0)
.
'/100)

</h3>


<p>
'
.
htmlspecialchars(
    $risk['summary']
    ??
    ''
)
.
'
</p>


<ul>

'
.
$countIssues =
    $issuesHtml
.
'

</ul>


</div>







<div class="card">


<h2>
HTTP
</h2>


<pre>

'
.
htmlspecialchars(
    json_encode(
        $report['http'],
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE
    )
)
.
'

</pre>


</div>








<div class="card">


<h2>
HTML Analysis
</h2>


<pre>

'
.
htmlspecialchars(
    json_encode(
        $report['html'],
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE
    )
)
.
'

</pre>


</div>







<div class="card">


<h2>
User-Agent Tests
</h2>


<pre>

'
.
htmlspecialchars(
    json_encode(
        $report['user_agents'],
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE
    )
)
.
'

</pre>


</div>






<div class="card">


<h2>
Redirects
</h2>


<pre>

'
.
htmlspecialchars(
    json_encode(
        $report['redirects'],
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE
    )
)
.
'

</pre>


</div>





</body>

</html>';

    }



}