<?php
/**
 * Web Risk Analyzer
 *
 * Redirect Analyzer
 *
 * File: src/RedirectAnalyzer.php
 */

declare(strict_types=1);


namespace Analyzer;


class RedirectAnalyzer
{


    private int $maxRedirects = 10;



    /**
     * Главный анализатор
     */
    public function analyze(
        string $url
    ): array {


        $chain = [];

        $currentUrl = $url;

        $visited = [];

        $redirectCount = 0;


        while (
            $redirectCount < $this->maxRedirects
        ) {


            /*
             * Защита от циклов
             */
            if (
                in_array(
                    $currentUrl,
                    $visited,
                    true
                )
            ) {

                break;

            }


            $visited[] =
                $currentUrl;



            $response =
                $this->checkUrl(
                    $currentUrl
                );



            $item = [

                'url' =>
                    $currentUrl,


                'status' =>
                    $response['status'],


                'location' =>
                    $response['location'] ?? null

            ];



            $chain[] =
                $item;




            /*
             * Если редиректа нет
             */
            if (
                empty(
                    $response['location']
                )
            ) {

                break;

            }



            $next =
                $this->normalizeUrl(
                    $currentUrl,
                    $response['location']
                );



            $currentUrl =
                $next;


            $redirectCount++;


        }





        return [

            'start_url' =>
                $url,


            'final_url' =>
                $currentUrl,


            'count' =>
                count($chain) - 1,


            'chain' =>
                $chain,


            'analysis' =>
                $this->analyzeChain(
                    $chain
                )

        ];


    }









    /**
     * Проверка одного URL
     */
    private function checkUrl(
        string $url
    ): array {


        $ch =
            curl_init();



        curl_setopt_array(
            $ch,
            [

                CURLOPT_URL =>
                    $url,


                CURLOPT_NOBODY =>
                    true,


                CURLOPT_HEADER =>
                    true,


                CURLOPT_RETURNTRANSFER =>
                    true,


                CURLOPT_FOLLOWLOCATION =>
                    false,


                CURLOPT_TIMEOUT =>
                    10

            ]
        );



        $response =
            curl_exec($ch);



        $status =
            curl_getinfo(
                $ch,
                CURLINFO_HTTP_CODE
            );


        curl_close($ch);




        $location = null;



        if (
            preg_match(
                '/location:\s*(.+)/i',
                $response,
                $match
            )
        ) {


            $location =
                trim(
                    $match[1]
                );

        }




        return [

            'status' =>
                $status,


            'location' =>
                $location

        ];

    }









    /**
     * Анализ цепочки
     */
    private function analyzeChain(
        array $chain
    ): array {


        $issues = [];

        $score = 0;



        foreach ($chain as $step) {


            $status =
                $step['status'];



            if (
                in_array(
                    $status,
                    [
                        301,
                        302,
                        307,
                        308
                    ],
                    true
                )
            ) {


                continue;

            }



            if (
                $status >= 400
            ) {


                $issues[] =
                    "Ошибка HTTP: {$status}";


                $score += 20;

            }


        }







        /*
         * Длинная цепочка
         */
        if (
            count($chain) > 4
        ) {


            $issues[] =
                'Слишком длинная цепочка редиректов';


            $score += 15;


        }







        /*
         * Проверяем HTTPS downgrade
         */
        if (
            $this->hasHttpsDowngrade(
                $chain
            )
        ) {


            $issues[] =
                'Переход с HTTPS на HTTP';


            $score += 25;


        }








        return [

            'score' =>
                min(
                    $score,
                    100
                ),


            'issues' =>
                $issues

        ];


    }









    /**
     * Проверка HTTPS -> HTTP
     */
    private function hasHttpsDowngrade(
        array $chain
    ): bool {


        foreach ($chain as $index=>$step) {


            if (
                isset(
                    $chain[$index + 1]
                )
            ) {


                $current =
                    strtolower(
                        $step['url']
                    );


                $next =
                    strtolower(
                        $chain[$index + 1]['url']
                    );



                if (
                    str_starts_with(
                        $current,
                        'https://'
                    )
                    &&
                    str_starts_with(
                        $next,
                        'http://'
                    )
                ) {


                    return true;

                }


            }

        }



        return false;

    }









    /**
     * Нормализация относительных URL
     */
    private function normalizeUrl(
        string $base,
        string $location
    ): string {


        if (
            str_starts_with(
                $location,
                'http'
            )
        ) {


            return $location;

        }



        $parts =
            parse_url(
                $base
            );



        if (
            str_starts_with(
                $location,
                '/'
            )
        ) {


            return
                $parts['scheme']
                .'://'
                .$parts['host']
                .$location;

        }




        return $location;

    }



}