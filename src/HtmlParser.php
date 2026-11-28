<?php
/**
 * Web Risk Analyzer
 *
 * HTML Parser Engine
 *
 * File: src/HtmlParser.php
 */

declare(strict_types=1);


namespace Analyzer;


class HtmlParser
{


    /**
     * Анализ HTML страницы
     */
    public function analyze(
        string $html
    ): array {


        if (empty($html)) {

            return [

                'empty' => true

            ];

        }



        libxml_use_internal_errors(true);



        $dom = new \DOMDocument();



        $loaded =
            @$dom->loadHTML(
                $html
            );



        if (!$loaded) {

            return [

                'parse_error' => true

            ];

        }



        $xpath =
            new \DOMXPath(
                $dom
            );





        return [

            'title' =>
                $this->getTitle($dom),


            'meta' =>
                $this->getMeta($xpath),


            'links' =>
                $this->analyzeLinks(
                    $xpath
                ),


            'scripts' =>
                $this->analyzeScripts(
                    $xpath
                ),


            'iframes' =>
                $this->analyzeIframes(
                    $xpath
                ),


            'forms' =>
                $this->analyzeForms(
                    $xpath
                ),


            'technologies' =>
                $this->detectTechnology(
                    $html
                ),


            'suspicious' =>
                $this->findSuspicious(
                    $html
                )

        ];


    }








    /**
     * Получение title
     */
    private function getTitle(
        \DOMDocument $dom
    ): ?string {


        $titles =
            $dom->getElementsByTagName(
                'title'
            );



        if (
            $titles->length > 0
        ) {


            return trim(
                $titles
                ->item(0)
                ->textContent
            );


        }



        return null;

    }








    /**
     * Meta данные
     */
    private function getMeta(
        \DOMXPath $xpath
    ): array {


        $result = [];



        $nodes =
            $xpath->query(
                '//meta'
            );



        foreach ($nodes as $node) {


            $name =
                strtolower(
                    $node->getAttribute(
                        'name'
                    )
                );


            $property =
                strtolower(
                    $node->getAttribute(
                        'property'
                    )
                );



            $content =
                $node->getAttribute(
                    'content'
                );



            if ($name) {

                $result[$name] =
                    $content;

            }


            if ($property) {

                $result[$property] =
                    $content;

            }


        }



        return $result;

    }









    /**
     * Анализ ссылок
     */
    private function analyzeLinks(
        \DOMXPath $xpath
    ): array {


        $links = [];

        $external = [];



        $nodes =
            $xpath->query(
                '//a[@href]'
            );



        foreach ($nodes as $node) {


            $url =
                trim(
                    $node
                    ->getAttribute(
                        'href'
                    )
                );



            $links[] =
                $url;



            if (
                preg_match(
                    '#^https?://#i',
                    $url
                )
            ) {

                $external[] =
                    $url;

            }


        }




        return [

            'total' =>
                count($links),


            'external' =>
                count($external),


            'list' =>
                array_slice(
                    $links,
                    0,
                    50
                )

        ];


    }










    /**
     * Анализ JavaScript
     */
    private function analyzeScripts(
        \DOMXPath $xpath
    ): array {


        $scripts = [];



        $nodes =
            $xpath->query(
                '//script'
            );



        foreach ($nodes as $node) {


            $src =
                $node->getAttribute(
                    'src'
                );



            if ($src) {

                $scripts[] =
                    $src;

            }

        }



        return [

            'count' =>
                count($scripts),


            'external' =>
                $scripts

        ];

    }









    /**
     * Проверка iframe
     */
    private function analyzeIframes(
        \DOMXPath $xpath
    ): array {


        $iframes = [];



        $nodes =
            $xpath->query(
                '//iframe'
            );



        foreach ($nodes as $node) {


            $iframes[] =
                $node->getAttribute(
                    'src'
                );


        }



        return [

            'count' =>
                count($iframes),


            'sources' =>
                $iframes

        ];

    }










    /**
     * Формы ввода
     */
    private function analyzeForms(
        \DOMXPath $xpath
    ): array {


        $forms = [];



        $nodes =
            $xpath->query(
                '//form'
            );



        foreach ($nodes as $form) {


            $forms[] = [

                'action' =>
                    $form->getAttribute(
                        'action'
                    ),


                'method' =>
                    strtoupper(
                        $form->getAttribute(
                            'method'
                        )
                    )

            ];

        }



        return [

            'count' =>
                count($forms),


            'items' =>
                $forms

        ];

    }










    /**
     * Определение технологий
     */
    private function detectTechnology(
        string $html
    ): array {


        $found = [];



        $patterns = [

            'WordPress' =>
                'wp-content|wp-includes',


            'Joomla' =>
                'joomla',


            'Drupal' =>
                'drupal',


            'Laravel' =>
                'laravel',


            'React' =>
                'react',


            'Vue' =>
                'vue'


        ];




        foreach ($patterns as $name=>$pattern) {


            if (
                preg_match(
                    "/$pattern/i",
                    $html
                )
            ) {


                $found[] =
                    $name;

            }


        }



        return $found;

    }










    /**
     * Поиск подозрительного содержимого
     */
    private function findSuspicious(
        string $html
    ): array {


        $result = [];



        $patterns =
            $GLOBALS['SUSPICIOUS_PATTERNS']
            ??
            [];



        foreach ($patterns as $pattern) {


            if (
                stripos(
                    $html,
                    $pattern
                ) !== false
            ) {


                $result[] =
                    $pattern;

            }


        }



        return [

            'found' =>
                count($result) > 0,


            'items' =>
                $result

        ];

    }



}