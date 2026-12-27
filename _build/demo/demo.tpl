<!doctype html>
<html lang="[[++cultureKey:default=`en`]]">
<head>
    <meta charset="[[++modx_charset]]">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>[[*pagetitle]] — [[++site_name]]</title>
    <link rel="stylesheet" href="[[++assets_url]]components/tickets3/css/web/default.css">
    <link rel="stylesheet" href="[[++assets_url]]components/tickets3/css/web/demo.css">
</head>
<body class="tickets3-demo">
    <div class="tickets3-demo__container">
        <header class="tickets3-demo__header">
            <p class="tickets3-demo__eyebrow">Tickets3 · MODX Revolution 3</p>
            <h1 class="tickets3-demo__title">[[*pagetitle]]</h1>
            <p class="tickets3-demo__lead">[[*description]]</p>
        </header>

        <nav class="tickets3-demo__nav" aria-label="Demo sections">
            <a class="tickets3-demo__nav-link" href="#sections">Разделы</a>
            <a class="tickets3-demo__nav-link" href="#latest">Последние</a>
            <a class="tickets3-demo__nav-link" href="#tickets">Тикеты</a>
            <a class="tickets3-demo__nav-link" href="#form">Форма тикета</a>
            <a class="tickets3-demo__nav-link" href="#comments">Комментарии и отзывы</a>
        </nav>

        <section class="tickets3-demo__section" id="sections">
            <h2 class="tickets3-demo__section-title">Разделы (getTickets3Sections)</h2>
            <div class="tickets3-demo__card">
                [[!getTickets3Sections? &parents=`0` &limit=`10`]]
            </div>
        </section>

        <section class="tickets3-demo__section" id="latest">
            <h2 class="tickets3-demo__section-title">Последние тикеты (TicketLatest)</h2>
            <div class="tickets3-demo__card">
                [[!TicketLatest? &limit=`5`]]
            </div>
        </section>

        <section class="tickets3-demo__section" id="tickets">
            <h2 class="tickets3-demo__section-title">Список тикетов (getTickets3)</h2>
            <div class="tickets3-demo__card">
                [[!getTickets3? &parents=`0` &limit=`10` &sortby=`id` &sortdir=`DESC`]]
            </div>
        </section>

        <section class="tickets3-demo__section" id="form">
            <h2 class="tickets3-demo__section-title">Форма тикета (TicketForm)</h2>
            <p class="tickets3-demo__hint">Форма создания тикета доступна авторизованным пользователям.</p>
            <div class="tickets3-demo__card">
                [[!TicketForm? &parents=`0`]]
            </div>
        </section>

        <section class="tickets3-demo__section" id="comments">
            <h2 class="tickets3-demo__section-title">Комментарии, отзывы и @mentions (TicketComments)</h2>
            <p class="tickets3-demo__hint">
                Доступны: встроенный редактор, подсказки пользователей по «@», дополнительные поля (оценка, заголовок, плюсы, рекомендация),
                загрузка файлов, голосование и подписки.
            </p>
            <div class="tickets3-demo__card">
                [[!TicketComments? &thread=`demo-thread` &allowGuest=`1` &enableCaptcha=`0`
                    &fields=`[{"name":"rating","label":"Оценка","type":"number","required":true,"min":1,"max":5},{"name":"title","label":"Заголовок отзыва","type":"text","required":true},{"name":"pros","label":"Достоинства","type":"textarea","required":false},{"name":"recommend","label":"Рекомендую","type":"checkbox","required":false}]`]]
            </div>
        </section>

        <section class="tickets3-demo__section" id="misc">
            <h2 class="tickets3-demo__section-title">Прочие сниппеты</h2>
            <div class="tickets3-demo__grid">
                <div class="tickets3-demo__card">
                    <h3 class="tickets3-demo__card-title">Мета тикета (TicketMeta)</h3>
                    [[!TicketMeta? &id=`[[++tickets3.demo_ticket_id]]`]]
                </div>
                <div class="tickets3-demo__card">
                    <h3 class="tickets3-demo__card-title">Последние комментарии (getComments)</h3>
                    [[!getComments? &limit=`5`]]
                </div>
                <div class="tickets3-demo__card">
                    <h3 class="tickets3-demo__card-title">Избранное (getStars)</h3>
                    [[!getStars? &class=`Ticket` &limit=`5`]]
                </div>
            </div>
        </section>

        <footer class="tickets3-demo__footer">
            <p>Демо-шаблон Tickets3. Стили задаются CSS-переменными в <code>demo.css</code> и легко переопределяются под вёрстку заказчика.</p>
        </footer>
    </div>
</body>
</html>
