/**
 * Web Risk Analyzer
 *
 * Frontend scripts
 *
 * File: assets/app.js
 */


document.addEventListener(
    "DOMContentLoaded",
    function () {


        const form =
            document.querySelector(
                "form"
            );


        const button =
            document.querySelector(
                "button[type='submit']"
            );



        if (!form || !button) {

            return;

        }






        form.addEventListener(
            "submit",
            function () {



                const url =
                    document.querySelector(
                        "input[name='url']"
                    );



                if (
                    !url.value.trim()
                ) {


                    alert(
                        "Введите URL сайта"
                    );


                    return false;

                }





                button.disabled =
                    true;



                button.innerHTML =
                    "⏳ Анализ выполняется...";





                button.style.opacity =
                    "0.7";



            }
        );







        /*
         * Автоматическое скрытие ошибок
         */

        const error =
            document.querySelector(
                ".error"
            );



        if (error) {


            setTimeout(
                function(){

                    error.style.opacity =
                        "0.8";

                },
                1000
            );


        }




    }
);