# web_risk_analyzer_fb

project/
│
├── index.php                 # веб-интерфейс  ✅
├── config.php                # настройки  ✅
│
├── src/
│   ├── HttpClient.php        # HTTP-запросы, таймауты, заголовки ✅
│   ├── HtmlParser.php        # анализ HTML ✅
│   ├── UserAgentTester.php   # проверка поведения разных User-Agent ✅
│   ├── RedirectAnalyzer.php  # цепочки редиректов ✅
│   ├── RiskAnalyzer.php      # оценка рисков ✅
│   ├── ReportBuilder.php     # генерация отчёта ✅
│   └── Utils.php             # вспомогательные функции
│
├── reports/
│   └── .gitkeep
│
├── assets/
│   ├── style.css ✅
│   └── app.js ✅
│
└── README.md ✅