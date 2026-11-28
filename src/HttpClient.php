<?php
/**
 * Web Risk Analyzer
 *
 * HTTP Client Engine
 *
 * File: src/HttpClient.php
 */

declare(strict_types=1);


namespace Analyzer;


class HttpClient
{


    private int $timeout;

    private int $connectTimeout;


    public function __construct()
    {

        $this->timeout =
            defined('HTTP_TIMEOUT')
                ? HTTP_TIMEOUT
                : 15;


        $this->connectTimeout =
            defined('HTTP_CONNECT_TIMEOUT')
                ? HTTP_CONNECT_TIMEOUT
                : 5;

    }





    /**
     * Основной HTTP запрос
     */
    public function request(
        string $url,
        ?string $userAgent = null
    ): array {


        $start = microtime(true);



        $ch = curl_init();


        if (!$ch) {

            throw new \Exception(
                'Не удалось инициализировать CURL'
            );

        }



        $headers = [];



        curl_setopt_array(
            $ch,
            [

                CURLOPT_URL =>
                    $url,


                CURLOPT_RETURNTRANSFER =>
                    true,


                CURLOPT_FOLLOWLOCATION =>
                    true,


                CURLOPT_MAXREDIRS =>
                    10,


                CURLOPT_CONNECTTIMEOUT =>
                    $this->connectTimeout,


                CURLOPT_TIMEOUT =>
                    $this->timeout,


                CURLOPT_HEADER =>
                    true,


                CURLOPT_SSL_VERIFYPEER =>
                    true,


                CURLOPT_SSL_VERIFYHOST =>
                    2,


                CURLOPT_USERAGENT =>
                    $userAgent
                    ??
                    'Web Risk Analyzer Bot',


                CURLOPT_ENCODING =>
                    '',

            ]
        );





        $response = curl_exec($ch);



        if ($response === false) {


            $error =
                curl_error($ch);


            curl_close($ch);



            throw new \Exception(
                'HTTP ошибка: ' . $error
            );

        }





        $info =
            curl_getinfo($ch);



        curl_close($ch);





        /*
         * Отделяем headers от body
         */

        $headerSize =
            $info['header_size'] ?? 0;



        $rawHeaders =
            substr(
                $response,
                0,
                $headerSize
            );


        $body =
            substr(
                $response,
                $headerSize
            );






        /*
         * Ограничение размера страницы
         */

        if (
            defined('MAX_PAGE_SIZE')
            &&
            strlen($body) > MAX_PAGE_SIZE
        ) {


            $body =
                substr(
                    $body,
                    0,
                    MAX_PAGE_SIZE
                );


        }





        $headers =
            $this->parseHeaders(
                $rawHeaders
            );






        return [

            'url' =>
                $url,


            'final_url' =>
                $info['url'] ?? $url,


            'status' =>
                $info['http_code'] ?? 0,


            'headers' =>
                $headers,


            'body' =>
                $body,


            'content_length' =>
                strlen($body),


            'content_type' =>
                $info['content_type'] ?? null,


            'redirect_count' =>
                $info['redirect_count'] ?? 0,


            'ssl_verify' =>
                $this->checkSSL($url),


            'response_time' =>
                round(
                    microtime(true)
                    -
                    $start,
                    4
                ),


            'curl_info' =>
                $info

        ];


    }







    /**
     * Парсинг HTTP заголовков
     */
    private function parseHeaders(
        string $raw
    ): array {


        $headers = [];



        $lines =
            explode(
                "\r\n",
                $raw
            );



        foreach ($lines as $line) {


            if (
                strpos(
                    $line,
                    ':'
                ) !== false
            ) {


                [
                    $key,
                    $value
                ] =
                    explode(
                        ':',
                        $line,
                        2
                    );


                $headers[
                    strtolower(
                        trim($key)
                    )
                ] =
                    trim($value);

            }


        }



        return $headers;

    }







    /**
     * Проверка HTTPS / SSL
     */
    private function checkSSL(
        string $url
    ): array {


        $result = [

            'https' =>
                false,


            'valid' =>
                false

        ];



        if (
            str_starts_with(
                strtolower($url),
                'https://'
            )
        ) {


            $result['https'] =
                true;



            $context =
                stream_context_create(
                    [
                        'ssl' => [
                            'capture_peer_cert'
                            => true
                        ]
                    ]
                );



            $stream =
                @stream_socket_client(

                    parse_url($url, PHP_URL_HOST)
                    .":443",

                    $errno,

                    $errstr,

                    5,

                    STREAM_CLIENT_CONNECT,

                    $context

                );



            if ($stream) {


                $result['valid'] =
                    true;


                fclose($stream);

            }


        }



        return $result;

    }






    /**
     * Быстрый HEAD запрос
     */
    public function head(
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


                CURLOPT_RETURNTRANSFER =>
                    true,


                CURLOPT_TIMEOUT =>
                    $this->timeout,


                CURLOPT_FOLLOWLOCATION =>
                    true

            ]
        );



        curl_exec($ch);



        $info =
            curl_getinfo($ch);



        curl_close($ch);



        return $info;

    }



}