---
layout: page
title: Резюме
description: "Виктор Разуваев, senior backend-разработчик. Ядро рекламной сети до 150 млн запросов в сутки, перенос старых систем, надёжная доставка событий."
---

<article class="cv">
  <header class="cv-top">
    <div>
      <p class="kicker">Резюме · Senior backend</p>
      <h1>Виктор Разуваев</h1>
      <p class="role">Больше 15 лет в PHP. Десять из них разрабатывал ядро рекламной сети: подбор рекламы, показы и клики при нагрузке до 150 млн запросов в сутки. Проектирую backend, где сбой стоит денег или данных. Использую AI-агентов в разработке, за архитектуру, проверку и релиз отвечаю сам.</p>
    </div>
    <p class="cv-contact">
      <a href="https://github.com/rasuvaeff">github.com/rasuvaeff</a><br>
      <a href="https://t.me/rasuvaeff">t.me/rasuvaeff</a><br>
      <a href="mailto:rasuvaeff@gmail.com">rasuvaeff@gmail.com</a><br>
      <a href="/ru/">rasuvaeff.github.io</a><br>
      <a class="no-print" href="/resume-ru.pdf" download="victor-razuvaev-resume-ru.pdf">Скачать PDF</a>
    </p>
  </header>

  <h2 id="experience">Опыт работы</h2>
  <div class="job">
    <h3>Backend-разработчик, компания в сфере социальных медиа</h3>
    <p class="period">Февраль 2025 — настоящее время</p>
    <p>Новая платформа для работы с креаторами (Yii3, PHP 8.5) и действующие SaaS-инструменты для социальных сетей (Yii2, PHP 8.3).</p>
    <ul>
      <li><strong>Каталог креаторов.</strong> Поиск, фильтры, карточка профиля и раскрытие контактов по квоте подписки, с учётом юридических требований.</li>
      <li><strong>Доступ для AI-ассистентов.</strong> Каталог открыт агентам клиента через MCP по личному ключу. Квоты и маскирование контактов те же, что на сайте, события ключей пишутся в журнал безопасности.</li>
      <li><strong>Аналитика без потери событий.</strong> События попадают в ClickHouse через transactional outbox.</li>
      <li><strong>Кодовая база, которую можно менять.</strong> Около 300 тыс. строк кода и тестов, 21 слой; границы между слоями проверяет Deptrac.</li>
      <li><strong>Поддержка SaaS на Yii2.</strong> Исправления, доработки и снижение технического долга в большом унаследованном проекте.</li>
    </ul>
  </div>
  <div class="job">
    <h3>Backend-разработчик, рекламная сеть <a href="https://buymedia.biz">buymedia.biz</a></h3>
    <p class="period">Апрель 2014 — июль 2024</p>
    <p>Сеть связывает своих рекламодателей с площадками; RTB служит дополнительным каналом. До 150 млн запросов на рекламу в сутки, около 100 млн с успешным подбором. 110 стран, более 2000 сайтов.</p>
    <ul>
      <li><strong>Ядро показа рекламы.</strong> Разработал и сопровождал всю цепочку: подбор объявления, показ, учёт показов и кликов.</li>
      <li><strong>Кабинеты и админка.</strong> Вдвоём с другим разработчиком сделали личные кабинеты и внутреннюю админку сети.</li>
      <li><strong>Рекламные форматы.</strong> Preroll, popunder/clickunder, in-page push: от разработки до сопровождения.</li>
      <li><strong>RTB.</strong> Интегрировал внешние сети на покупку и продажу трафика.</li>
      <li><strong>Данные под нагрузкой.</strong> MySQL для операций, ClickHouse для статистики, Redis и Memcached для снижения нагрузки на базу.</li>
    </ul>
  </div>
  <div class="job">
    <h3>До 2014 года</h3>
    <p>Официальный сайт футбольного клуба, интернет-магазины, сайт агентства недвижимости.</p>
  </div>

  <h2 id="projects">Собственный продукт: <a href="https://cska.in">cska.in</a></h2>
  <p>Сообщество болельщиков, которое живёт с 2003 года. Один перенёс его со старого CodeIgniter на Yii3 и PHP 8.5 и поддерживаю в продакшене. <a href="/ru/cases/cska-in">Кейс: как прошёл перенос</a>.</p>
  <ul class="facts">
    <li><strong>Перенос без потери истории.</strong> Больше 470 тыс. сообщений гостевой, матчи, статистика и личная переписка. Итоги сверены со старой базой, номера профилей и сообщений прежние, адреса основных разделов ведут на новые.</li>
    <li><strong>Релизы без остановки.</strong> Копии приложения заменяются по очереди; если новая не прошла проверку, работает прежняя.</li>
    <li><strong>Ничего не теряется и не дублируется.</strong> Письма и обработка видео записываются в одной транзакции с данными, повторная отправка формы не создаёт дубль.</li>
    <li><strong>PHP без запуска на каждый запрос.</strong> Приложение живёт в памяти между запросами; отдельная проверка следит, чтобы данные одного посетителя не попали к другому.</li>
    <li><strong>Быстрый поиск и проверяемое качество.</strong> 35 мс вместо 283 мс по всей гостевой. Более 5300 тестов ловят 96% намеренно внесённых ошибок.</li>
  </ul>

  <h2 id="open-source">Открытый код: какие проблемы решает</h2>
  <p>Можно проверить за полминуты: <a href="/ru/demo/double-pay">клиент дважды нажал «Оплатить»</a>, и видно, сколько спишется с пакетом и без него. На настоящем PHP прямо в браузере.</p>
  <ul class="facts">
    <li><strong>Событие или письмо теряется при сбое.</strong> <a href="/ru/packages/outbox">outbox</a> записывает его вместе с данными и отправляет с повторами.</li>
    <li><strong>Повтор запроса создаёт дубль или второе списание.</strong> <a href="/ru/packages/idempotency">idempotency</a> выполняет одинаковый запрос один раз.</li>
    <li><strong>Ссылка пользователя открывает доступ к внутренней сети.</strong> <a href="/ru/packages/pinned-http-client">pinned-http-client</a> проверяет каждый адрес.</li>
    <li><strong>AI-агенту опасно давать доступ к системе.</strong> <a href="/ru/packages/mcp">mcp</a> ограничивает вызовы и видимость операций; есть интеграции с <a href="/ru/packages/laravel-mcp">Laravel</a> и <a href="/ru/packages/symfony-mcp">Symfony</a>.</li>
    <li><strong>Обычные тесты пропускают редкие сбои.</strong> <a href="/ru/packages/property-testing-core">property-testing</a> проверяет код на сотнях случайных входов и сводит ошибку к простому примеру.</li>
    <li><strong>Вклад в чужие проекты.</strong> Исправил поиск миграций в <a href="https://github.com/yiisoft/db-migration/pull/350">yiisoft/db-migration</a>: команда завершалась успешно, не создав таблиц. Принят PR в <a href="https://github.com/yiisoft/yii-runner-rapira/pull/7">yiisoft/yii-runner-rapira</a>.</li>
  </ul>
  <p>Всего на Packagist более 100 библиотек, у каждой в <a href="/ru/packages">каталоге</a> названа проблема, которую она решает.</p>

  <h2 id="how">Как работаю с AI</h2>
  <ul class="facts">
    <li><strong>Агент пишет, я отвечаю.</strong> Он работает по моим правилам и проходит автоматические проверки, без моей команды не сливает изменения и не выпускает релизы. <a href="https://github.com/rasuvaeff/php-package-toolkit">Правила и инструменты открыты</a>.</li>
    <li><strong>Проверяю и сами проверки.</strong> Обнаружил, что метрика качества тестов завышена: собственный порог реально держали 4 пакета из 75. Пороги оставил прежними, усиливать пришлось тесты.</li>
  </ul>

  <h2 id="stack">Стек</h2>
  <div>
    <div class="stack-row"><b>Основное</b><ul class="stack-group"><li>PHP 8.3–8.5</li><li>Yii3</li><li>Yii2</li><li>SQL</li><li>PSR</li></ul></div>
    <div class="stack-row"><b>Данные</b><ul class="stack-group"><li>MySQL</li><li>PostgreSQL</li><li>ClickHouse</li><li>Redis</li><li>Memcached</li></ul></div>
    <div class="stack-row"><b>События</b><ul class="stack-group"><li>Temporal</li><li>Очереди</li><li>Transactional outbox</li><li>Centrifugo</li><li>Вебхуки</li></ul></div>
    <div class="stack-row"><b>Эксплуатация</b><ul class="stack-group"><li>Docker</li><li>Linux</li><li>Nginx</li><li>GitHub Actions</li><li>OpenTelemetry</li><li>Prometheus</li><li>Grafana</li></ul></div>
    <div class="stack-row"><b>Качество</b><ul class="stack-group"><li>Psalm</li><li>Deptrac</li><li>Rector</li><li>Infection</li><li>PHPUnit</li><li>Testo</li><li>Codeception</li></ul></div>
    <div class="stack-row"><b>AI</b><ul class="stack-group"><li>Model Context Protocol</li><li>Claude Code</li></ul></div>
  </div>
</article>
