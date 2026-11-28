<?php
/**
 * Web Risk Analyzer
 *
 * Risk Calculation Engine v2
 *
 * File: src/RiskAnalyzer.php
 */

declare(strict_types=1);


namespace Analyzer;


class RiskAnalyzer
{


    public function calculate(
        array $data
    ): array {


        $score = 0;

        $issues = [];



        $this->checkHttps(
            $data,
            $score,
            $issues
        );


        $this->checkHeaders(
            $data,
            $score,
            $issues
        );


        $this->checkHtml(
            $data,
            $score,
            $issues
        );


        $this->checkUserAgents(
            $data,
            $score,
            $issues
        );


        $this->checkRedirects(
            $data,
            $score,
            $issues
        );


        /*
         * Новые проверки v2
         */

        $this->checkEmptyResponse(
            $data,
            $score,
            $issues
        );


        $this->checkCloudflare(
            $data,
            $score,
            $issues
        );


        $this->checkBotProtection(
            $data,
            $score,
            $issues
        );




        $score =
            min(
                $score,
                100
            );



        return [

            'score'=>$score,

            'level'=>
                $this->getLevel(
                    $score
                ),

            'issues'=>$issues,

            'summary'=>
                $this->summary(
                    $score,
                    $issues
                )

        ];


    }









    private function checkHttps(
        array $data,
        int &$score,
        array &$issues
    ): void {


        $ssl =
            $data['http']['ssl_verify']
            ??
            [];


        if (
            empty(
                $ssl['https']
            )
        ){

            $score += 20;


            $issues[]=[

                'type'=>'security',

                'message'=>
                    'Сайт работает без HTTPS'

            ];

        }

    }









    private function checkHeaders(
        array $data,
        int &$score,
        array &$issues
    ): void {


        $headers =
            $data['http']['headers']
            ??
            [];


        $required =
            $GLOBALS['SECURITY_HEADERS']
            ??
            [];



        foreach ($required as $header){


            if(
                !isset(
                    $headers[$header]
                )
            ){


                $score += 5;


                $issues[]=[

                    'type'=>'header',

                    'message'=>
                    "Отсутствует заголовок безопасности: {$header}"

                ];

            }

        }


    }









    private function checkHtml(
        array $data,
        int &$score,
        array &$issues
    ): void {


        $html =
            $data['html']
            ??
            [];



        if(
            !empty(
                $html['suspicious']['found']
            )
        ){


            $score += 15;


            $issues[]=[

                'type'=>'html',

                'message'=>
                'Найдены подозрительные элементы HTML'

            ];

        }




        if(
            ($html['iframes']['count'] ?? 0) > 0
        ){


            $score += 5;


            $issues[]=[

                'type'=>'html',

                'message'=>
                'Страница содержит iframe'

            ];

        }

    }









    private function checkUserAgents(
        array $data,
        int &$score,
        array &$issues
    ): void {



        $ua =
            $data['ua']['comparison']
            ??
            [];



        if(
            !empty(
                $ua['different_content']
            )
        ){


            $score += 20;


            $issues[]=[

                'type'=>'cloaking',

                'message'=>
                'Разное содержимое для разных User-Agent'

            ];

        }


    }









    private function checkRedirects(
        array $data,
        int &$score,
        array &$issues
    ): void {


        $redirect =
            $data['redirects']['analysis']
            ??
            [];



        if(
            !empty(
                $redirect['issues']
            )
        ){


            $score +=
                $redirect['score']
                ??
                0;



            foreach(
                $redirect['issues']
                as $issue
            ){


                $issues[]=[

                    'type'=>'redirect',

                    'message'=>$issue

                ];

            }


        }

    }









    /**
     * Проверка пустого ответа
     */
    private function checkEmptyResponse(
        array $data,
        int &$score,
        array &$issues
    ): void {



        $http =
            $data['http']
            ??
            [];



        $status =
            $http['status']
            ??
            0;



        $length =
            $http['content_length']
            ??
            0;



        if(
            $status === 200
            &&
            $length < 100
        ){


            $score += 25;


            $issues[]=[

                'type'=>'content',

                'message'=>
                'HTTP 200 получен, но HTML содержимое практически отсутствует'

            ];

        }


    }









    /**
     * Проверка Cloudflare
     */
    private function checkCloudflare(
        array $data,
        int &$score,
        array &$issues
    ): void {



        $headers =
            $data['http']['headers']
            ??
            [];



        $isCloudflare =
            isset(
                $headers['server']
            )
            &&
            stripos(
                $headers['server'],
                'cloudflare'
            ) !== false;



        $hasCfRay =
            isset(
                $headers['cf-ray']
            );




        if(
            $isCloudflare
            ||
            $hasCfRay
        ){


            $issues[]=[

                'type'=>'infrastructure',

                'message'=>
                'Обнаружен Cloudflare'

            ];



        }

    }









    /**
     * Проверка антибот защиты
     */
    private function checkBotProtection(
        array $data,
        int &$score,
        array &$issues
    ): void {



        $body =
            strtolower(
                $data['http']['body']
                ??
                ''
            );



        $patterns=[

            'checking your browser',

            'just a moment',

            'challenge-platform',

            'cf-chl',

            'captcha'

        ];




        foreach($patterns as $pattern){


            if(
                strpos(
                    $body,
                    $pattern
                ) !== false
            ){


                $score += 30;


                $issues[]=[

                    'type'=>'bot_protection',

                    'message'=>
                    'Обнаружена антибот-защита: '.$pattern

                ];



            }

        }



    }









    private function getLevel(
        int $score
    ): string {


        if(
            $score <= 30
        ){

            return 'LOW';

        }


        if(
            $score <= 70
        ){

            return 'MEDIUM';

        }


        return 'HIGH';


    }









    private function summary(
        int $score,
        array $issues
    ): string {



        $count =
            count($issues);



        if(
            $score <=30
        ){

            return
            "Низкий риск. Найдено проблем: {$count}";

        }



        if(
            $score <=70
        ){

            return
            "Средний риск. Требуется внимание. Проблем: {$count}";

        }



        return
        "Высокий риск! Обнаружено проблем: {$count}";


    }



}