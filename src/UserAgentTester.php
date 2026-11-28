<?php
/**
 * Web Risk Analyzer
 *
 * User Agent Testing Engine
 *
 * File: src/UserAgentTester.php
 */

declare(strict_types=1);


namespace Analyzer;


class UserAgentTester
{


    private HttpClient $client;



    public function __construct()
    {

        $this->client =
            new HttpClient();

    }






    /**
     * Главный запуск проверки
     */
    public function test(
        string $url
    ): array {


        $agents =
            $GLOBALS['USER_AGENTS']
            ??
            [];



        $results = [];



        foreach ($agents as $name=>$agent) {


            try {


                $response =
                    $this->client->request(
                        $url,
                        $agent
                    );



                $results[$name] = [

                    'status' =>
                        $response['status'],


                    'size' =>
                        $response['content_length'],


                    'time' =>
                        $response['response_time'],


                    'title' =>
                        $this->extractTitle(
                            $response['body']
                        ),


                    'hash' =>
                        md5(
                            $response['body']
                        )

                ];



            } catch (\Throwable $e) {


                $results[$name] = [

                    'error' =>
                        $e->getMessage()

                ];


            }


        }






        return [

            'agents' =>
                $results,


            'comparison' =>
                $this->compare(
                    $results
                )

        ];


    }









    /**
     * Сравнение ответов
     */
    private function compare(
        array $results
    ): array {


        $sizes = [];

        $hashes = [];

        $statuses = [];



        foreach ($results as $name=>$data) {


            if (
                isset(
                    $data['size']
                )
            ) {


                $sizes[$name] =
                    $data['size'];

            }



            if (
                isset(
                    $data['hash']
                )
            ) {


                $hashes[$name] =
                    $data['hash'];

            }




            if (
                isset(
                    $data['status']
                )
            ) {


                $statuses[$name] =
                    $data['status'];

            }


        }






        return [

            'different_sizes' =>
                $this->hasDifference(
                    $sizes
                ),


            'different_content' =>
                $this->hasDifference(
                    $hashes
                ),


            'different_statuses' =>
                $this->hasDifference(
                    $statuses
                ),


            'risk' =>
                $this->calculateRisk(
                    $sizes,
                    $hashes,
                    $statuses
                )

        ];


    }









    /**
     * Есть ли различия
     */
    private function hasDifference(
        array $data
    ): bool {


        if (
            count($data) < 2
        ) {

            return false;

        }



        return count(
            array_unique(
                $data
            )
        ) > 1;


    }









    /**
     * Оценка подозрительности
     */
    private function calculateRisk(
        array $sizes,
        array $hashes,
        array $statuses
    ): array {


        $score = 0;

        $reasons = [];





        /*
         * Разный HTML
         */
        if (
            count(
                array_unique(
                    $hashes
                )
            ) > 1
        ) {


            $score += 20;


            $reasons[] =
                'Разное содержимое для разных User-Agent';

        }






        /*
         * Большая разница размеров
         */
        if (
            !empty($sizes)
        ) {


            $max =
                max($sizes);


            $min =
                min($sizes);



            if (
                $max > 0
                &&
                ($max / max($min,1)) > 2
            ) {


                $score += 10;


                $reasons[] =
                    'Сильная разница размера страниц';

            }


        }








        /*
         * Разные HTTP ответы
         */
        if (
            count(
                array_unique(
                    $statuses
                )
            ) > 1
        ) {


            $score += 15;


            $reasons[] =
                'Разные HTTP-коды для клиентов';


        }





        return [

            'score' =>
                min(
                    $score,
                    100
                ),


            'reasons' =>
                $reasons

        ];


    }









    /**
     * Получение title
     */
    private function extractTitle(
        string $html
    ): ?string {


        if (
            preg_match(
                '/<title>(.*?)<\/title>/is',
                $html,
                $match
            )
        ) {


            return trim(
                strip_tags(
                    $match[1]
                )
            );

        }



        return null;

    }



}