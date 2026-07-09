<!DOCTYPE html>
<html lang="ru" class="scroll-smooth">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0" />
    <title>BiKuBe — локальная операционная система услуг</title>
    <meta name="description" content="BiKuBe V1: доставка продуктов, поручения, крупногабарит и small moving help в Narvik/Ballangen. P1/P2 услуги показываются только как недоступные до проверки." />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body>

@php
$categories = [
    ['title' => 'Доставка',               'image' => asset('images/bikube/home/v2/category-delivery.jpg'),    'href' => '/services/delivery'],
    ['title' => 'Переезд — позже',        'image' => asset('images/bikube/home/v2/category-moving.jpg'),    'href' => '/services/moving'],
    ['title' => 'Мастер — позже',           'image' => asset('images/bikube/home/v2/category-handyman.jpg'),  'href' => '/services/handyman'],
    ['title' => 'Эко — позже',          'image' => asset('images/bikube/home/v2/category-eco.jpg'),       'href' => '/services/eco'],
    ['title' => 'Соц./health — недоступно',       'image' => asset('images/bikube/home/v2/category-social.jpg'),    'href' => '/services/social-help'],
    ['title' => 'Индивидуальный помощник', 'image' => asset('images/bikube/home/v2/category-assistant.jpg'), 'href' => '/services/personal-task'],
    ['title' => 'Эвакуатор — недоступно',              'image' => asset('images/bikube/home/v2/category-tow.jpg'),        'href' => '/services/tow'],
    ['title' => 'Доска объявлений',        'image' => asset('images/bikube/home/v2/category-classifieds.jpg'),'href' => '/classifieds'],
    ['title' => 'IT — позже',          'image' => asset('images/bikube/home/v2/category-it.jpg'),        'href' => '/services/it'],
    ['title' => 'Еда — недоступно в V1',                'image' => asset('images/bikube/home/v2/category-food.jpg'),       'href' => '/services/food'],
];

$popularScenarios = [
    ['title' => 'Доставка продуктов',       'image' => asset('images/bikube/home/v2/category-delivery.jpg'),    'href' => '/services/delivery'],
    ['title' => 'Готовые блюда — недоступно',    'image' => asset('images/bikube/home/v2/category-food.jpg'),        'href' => '/services/food'],
    ['title' => 'Крупногабаритная доставка','image' => asset('images/bikube/home/v2/category-moving.jpg'),      'href' => '/services/delivery'],
    ['title' => 'Переезд квартиры — позже',         'image' => asset('images/bikube/home/v2/category-moving.jpg'),      'href' => '/services/moving'],
    ['title' => 'Сборка мебели — позже',            'image' => asset('images/bikube/home/v2/category-handyman.jpg'),    'href' => '/services/handyman'],
    ['title' => 'Вывоз мебели — позже',             'image' => asset('images/bikube/home/v2/category-classifieds.jpg'), 'href' => '/services/eco'],
    ['title' => 'Эвакуатор — недоступно',           'image' => asset('images/bikube/home/v2/banner-roadside.png'),      'href' => '/services/tow'],
    ['title' => 'Доставка из объявлений — позже',   'image' => asset('images/bikube/home/v2/category-classifieds.jpg'), 'href' => '/classifieds'],
];

$benefits = [
    ['title' => 'Прозрачные цены',      'text' => 'Без скрытых сборов и переплат'],
    ['title' => 'Проверенные исполнители','text' => 'Учитываем отзывы и верификацию'],
    ['title' => 'Резерв после quote',    'text' => 'Карта резервируется только после принятия цены'],
    ['title' => 'Ручная поддержка',     'text' => 'Свяжитесь с BiKuBe перед подтверждением, если что-то неясно'],
    ['title' => 'Честный статус',       'text' => 'Без fake GPS/ETA; этапы обновляются по реальным действиям'],
    ['title' => 'Локальный сервис',     'text' => 'Narvik, Ballangen, Ofoten'],
];
@endphp

<div class="bk-home">
    <header class="bk-header">
        <div class="bk-nav">
            <a class="bk-logo" href="/">
                <span class="bk-logo-mark"></span>
                <span>BiKuBe</span>
            </a>
            <nav class="bk-menu">
                <a href="#services">Услуги</a>
                <a href="#categories">Категории</a>
                <a href="#how-it-works">Как это работает</a>
                <a href="#business">Для бизнеса</a>
                <a href="#partners">Партнёрам</a>
                <a href="#contact">Контакты</a>
            </nav>
            <button class="bk-search" aria-label="Search">⌕</button>
            <div class="bk-nav-actions">
                @auth
                    <a class="bk-btn bk-btn-ghost" href="/admin">Кабинет</a>
                @else
                    <a class="bk-btn bk-btn-ghost" href="/login">Войти</a>
                @endauth
                <a class="bk-btn bk-btn-primary" href="/services/delivery">Создать заказ</a>
            </div>
        </div>

        <section class="bk-hero">
            <div class="bk-hero-copy">
                <div class="bk-chip"><span class="bk-pin"></span>Narvik, Norway <span class="bk-flag">NO</span></div>
                <h1>BiKuBe — локальная<br><span>операционная система услуг</span></h1>
                <p>BiKuBe V1 запускает только безопасные городские сценарии: продукты, поручения, крупногабарит и small moving help. Остальные направления ждут юридической и операционной проверки.</p>
                <div class="bk-hero-actions">
                    <a class="bk-btn bk-btn-primary" href="#categories">Выбрать услугу</a>
                    <a class="bk-btn bk-btn-dark" href="/become-worker">Стать партнёром</a>
                </div>
                <div class="bk-kpis">
                    <div><strong>10+</strong><span>категорий</span></div>
                    <div><strong>Manual</strong><span>поддержка</span></div>
                    <div><strong>Безопасно</strong><span>онлайн-заказы</span></div>
                    <div><strong>Локально</strong><span>исполнители Narvik</span></div>
                </div>
            </div>
            <div class="bk-hero-art" aria-label="BiKuBe hero image"></div>
        </section>
    </header>

    <main class="bk-main">
        <section id="categories" class="bk-section">
            <div class="bk-section-head">
                <h2>Все категории услуг</h2>
                <p>Выберите категорию и закажите услугу за пару кликов</p>
            </div>
            <div class="bk-categories-grid">
                @foreach($categories as $index => $category)
                    <a href="{{ $category['href'] }}" class="bk-category-card" style="--bg:url('{{ $category['image'] }}')">
                        <span class="bk-category-num">{{ $index + 1 }}.</span>
                        <span class="bk-category-title">{{ $category['title'] }}</span>
                        <span class="bk-card-arrow">→</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section id="services" class="bk-section">
            <div class="bk-row-head">
                <div>
                    <h2>Популярные сценарии</h2>
                    <p>Готовые решения для ваших задач</p>
                </div>
                <div class="bk-row-nav">
                    <button type="button" onclick="bkScroll('bk-scenarios', -1)" aria-label="Назад">←</button>
                    <button type="button" onclick="bkScroll('bk-scenarios', 1)" aria-label="Вперёд">→</button>
                </div>
            </div>
            <div id="bk-scenarios" class="bk-horizontal">
                @foreach($popularScenarios as $scenario)
                    <a href="{{ $scenario['href'] }}" class="bk-scenario-card" style="--bg:url('{{ $scenario['image'] }}')">
                        <span>{{ $scenario['title'] }}</span>
                        <em>Заказать</em>
                    </a>
                @endforeach
            </div>
        </section>

        <section id="how-it-works" class="bk-section">
            <div class="bk-section-head">
                <h2>Как это работает</h2>
            </div>
            <div class="bk-steps">
                <article>
                    <span class="bk-step-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></svg>
                    </span>
                    <div><h3>Выберите услугу</h3><p>Выберите категорию и укажите детали заказа.</p></div>
                </article>
                <article>
                    <span class="bk-step-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M7 3h8l4 4v14H7z"/><path d="M15 3v5h5M10 13h7M10 17h5"/><circle cx="6" cy="18" r="3"/></svg>
                    </span>
                    <div><h3>Оформите заказ</h3><p>Укажите адрес, время и детали. Оплатите удобно.</p></div>
                </article>
                <article>
                    <span class="bk-step-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.6-4 5-6 8-6s6.4 2 8 6"/><path d="m16 13 2 2 4-5"/></svg>
                    </span>
                    <div><h3>Мы назначим исполнителя</h3><p>Проверенный исполнитель примет ваш заказ.</p></div>
                </article>
                <article>
                    <span class="bk-step-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 21s7-5.3 7-12a7 7 0 1 0-14 0c0 6.7 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/><path d="M7 21h10"/></svg>
                    </span>
                    <div><h3>Следите за выполнением</h3><p>Отслеживайте статус в реальном времени.</p></div>
                </article>
            </div>
        </section>

        <section class="bk-section">
            <div class="bk-section-head">
                <h2>Почему выбирают BiKuBe</h2>
            </div>
            <div class="bk-benefits">
                @foreach($benefits as $benefit)
                    <article>
                        <span class="bk-benefit-icon" aria-hidden="true">
                            @switch($loop->index)
                                @case(0)
                                    <svg viewBox="0 0 24 24"><path d="M7 21h10M12 3v18M8 7h8M6 10l-3 6h6zm12 0-3 6h6z"/></svg>
                                    @break
                                @case(1)
                                    <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21c1.5-4 4-6 7-6s5.5 2 7 6"/><path d="m16 12 2 2 4-5"/></svg>
                                    @break
                                @case(2)
                                    <svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h4"/></svg>
                                    @break
                                @case(3)
                                    <svg viewBox="0 0 24 24"><path d="M4 13a8 8 0 0 1 16 0"/><path d="M4 13v4a2 2 0 0 0 2 2h1v-7H6a2 2 0 0 0-2 1zm16 0v4a2 2 0 0 1-2 2h-1v-7h1a2 2 0 0 1 2 1z"/><path d="M14 21h2a4 4 0 0 0 4-4"/></svg>
                                    @break
                                @case(4)
                                    <svg viewBox="0 0 24 24"><path d="M12 21s7-5.2 7-12A7 7 0 1 0 5 9c0 6.8 7 12 7 12z"/><path d="m9 9 2 2 4-4"/></svg>
                                    @break
                                @default
                                    <svg viewBox="0 0 24 24"><path d="M12 2v20M4 7c5 0 8 3 8 8-5 0-8-3-8-8zm16 0c-5 0-8 3-8 8 5 0 8-3 8-8z"/></svg>
                            @endswitch
                        </span>
                        <div>
                            <h3>{{ $benefit['title'] }}</h3>
                            <p>{{ $benefit['text'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="bk-section bk-split-grid">
            <a href="/classifieds" class="bk-banner bk-banner-purple">
                <h3>Доска объявлений + доставка</h3>
                <p>Покупайте и продавайте легко. Мы доставим безопасно.</p>
                <span>Перейти к объявлениям</span>
            </a>
            <a href="/services/tow" class="bk-banner bk-banner-orange">
                <h3>Эвакуатор — не открыт в V1</h3>
                <p>Круглосуточная помощь в Narvik и окрестностях.</p>
                <span>Вызвать эвакуатор</span>
            </a>
        </section>

        <section class="bk-section bk-split-grid">
            <a href="/services/it" class="bk-banner bk-banner-blue bk-banner-image-ready">
                <h3>IT & Маркетинг для бизнеса</h3>
                <p>Сайты, брендинг, автоматизация, продвижение.</p>
                <span>Подробнее об услугах</span>
            </a>
            <a href="/services/food" class="bk-banner bk-banner-food bk-banner-image-ready">
                <h3>Доставка еды — не открыта в V1</h3>
                <p>Авторские блюда, кейтеринг и доставка по Narvik.</p>
                <span>Статус услуги</span>
            </a>
        </section>

        <section id="business" class="bk-section bk-split-grid">
            <a href="/register" class="bk-banner bk-banner-business bk-banner-image-ready">
                <h3>Для бизнеса</h3>
                <p>Корпоративные заказы, API-интеграции, аналитика и SLA.</p>
                <span>Стать бизнес-клиентом</span>
            </a>
            <a id="partners" href="/become-worker" class="bk-banner bk-banner-partner bk-banner-image-ready">
                <h3>Для партнёров и исполнителей</h3>
                <p>Гибкий график, быстрые выплаты и поток заказов рядом.</p>
                <span>Стать партнёром</span>
            </a>
        </section>

        <section class="bk-section bk-control">
            <div class="bk-control-left">
                <h3>Всё под контролем</h3>
                <p>Мобильное приложение для клиентов и партнёров. Управляйте заказами легко и удобно.</p>
                <div class="bk-store-row">
                    <a href="#" class="bk-store-btn">Загрузить в App Store</a>
                    <a href="#" class="bk-store-btn">Доступно в Google Play</a>
                    <div class="bk-qr">QR</div>
                </div>
            </div>
            <div class="bk-control-right">
                <article class="bk-control-card bk-control-phone" style="--bg:url('{{ asset('images/bikube/home/set1/img-12.png') }}')"></article>
                <article class="bk-control-card bk-control-map" style="--bg:url('{{ asset('images/bikube/home/set1/img-14.png') }}')"></article>
                <article class="bk-control-card bk-control-panel" style="--bg:url('{{ asset('images/bikube/home/set1/img-13.png') }}')"></article>
            </div>
        </section>
    </main>

    <footer id="contact" class="bk-footer">
        <div class="bk-footer-grid">
            <div>
                <a class="bk-logo bk-logo-footer" href="/">
                    <span class="bk-logo-mark"></span>
                    <span>BiKuBe</span>
                </a>
                <p>GLF BiKuBe — локальная операционная система услуг для Narvik и Ofoten.</p>
            </div>
            <div>
                <h4>Услуги</h4>
                <a href="/services/delivery">Доставка</a>
                <a href="/services/moving">Переезд</a>
                <a href="/services/handyman">Мастер на час</a>
                <a href="/services/eco">Эко-услуги — позже</a>
            </div>
            <div>
                <h4>Компания</h4>
                <a href="/">Каталог услуг</a>
                <a href="/become-worker">Партнёрам</a>
                <a href="/admin">Личный кабинет</a>
                <a href="/classifieds">Объявления — позже</a>
            </div>
            <div>
                <h4>Контакты</h4>
                <a href="mailto:support@bikube.no">support@bikube.no</a>
                <span>Support: contact BiKuBe before confirming a delivery if anything is unclear.</span>
                <span>Narvik / Ballangen pilot, Norway</span>
            </div>
        </div>
        <div class="bk-footer-bottom">
            <span>© {{ date('Y') }} BiKuBe Ecosystem. All rights reserved.</span>
            <div>
                <a href="{{ route('public.legal.privacy') }}">Политика конфиденциальности</a>
                <a href="{{ route('public.legal.terms') }}">Пользовательское соглашение</a>
            </div>
        </div>
    </footer>
</div>

<script>
    function bkScroll(id, direction) {
        const row = document.getElementById(id);
        if (!row) return;
        row.scrollBy({ left: direction * 320, behavior: 'smooth' });
    }
</script>

<style>
    html,
    body {
        max-width: 100%;
        overflow-x: hidden;
        margin: 0;
        padding: 0;
    }

    .bk-home,
    .bk-home * {
        box-sizing: border-box;
    }

    .bk-home {
        background:
            radial-gradient(85% 70% at 50% 0%, rgba(16, 47, 101, 0.45) 0%, rgba(4, 10, 30, 0) 65%),
            linear-gradient(180deg, #061326 0%, #041022 100%);
        color: #f8fbff;
        min-height: 100vh;
        overflow-x: clip;
        font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        -webkit-font-smoothing: antialiased;
    }

    .bk-header, .bk-main, .bk-footer {
        width: 100%;
        padding-inline: 20px;
        margin-inline: auto;
        box-sizing: border-box;
    }

    .bk-nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 10px 16px;
        margin-top: 0;
        border: 1px solid rgba(161, 196, 255, 0.12);
        border-radius: 0 0 10px 10px;
        background: rgba(4, 11, 28, 0.94);
        backdrop-filter: blur(8px);
        position: relative;
        z-index: 30;
    }

    .bk-logo {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #f2f8ff;
        font-weight: 800;
        font-size: 30px;
        line-height: 1;
        text-decoration: none;
        letter-spacing: -0.01em;
    }

    .bk-logo-mark {
        width: 14px;
        height: 14px;
        border-radius: 999px;
        background: linear-gradient(135deg, #9cd60b, #67a607);
        box-shadow: 0 0 0 4px rgba(151, 219, 21, 0.16);
        position: relative;
    }

    .bk-logo-mark::after {
        content: "";
        position: absolute;
        inset: 3px;
        border-radius: 999px;
        background: #061326;
    }

    .bk-menu {
        display: flex;
        gap: 18px;
        align-items: center;
    }

    .bk-menu a {
        color: #cde2ff;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
    }

    .bk-search {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        border: 1px solid rgba(156, 192, 240, 0.25);
        background: rgba(8, 20, 42, .75);
        color: #d9ebff;
        cursor: pointer;
        font-size: 18px;
        line-height: 1;
    }

    .bk-menu a:hover { color: #9ed11b; }

    .bk-nav-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .bk-btn {
        text-decoration: none;
        border-radius: 8px;
        font-weight: 700;
        font-size: 13px;
        padding: 9px 16px;
        border: 1px solid transparent;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all .2s ease;
    }

    .bk-btn-primary {
        background: linear-gradient(135deg, #97d80f, #76b90e);
        color: #041022;
    }

    .bk-btn-primary:hover { filter: brightness(1.06); }

    .bk-btn-ghost {
        border-color: rgba(255, 255, 255, 0.22);
        color: #f3f8ff;
        background: rgba(10, 23, 47, 0.45);
    }

    .bk-btn-dark {
        border-color: rgba(145, 172, 205, 0.4);
        color: #d6eaff;
        background: rgba(8, 20, 41, 0.78);
    }

    .bk-hero {
        margin-top: 0;
        display: block;
        min-height: 328px;
        padding: 28px 28px 20px;
        border: 1px solid rgba(130, 168, 225, 0.15);
        border-radius: 0 0 14px 14px;
        background-image:
            linear-gradient(90deg, rgba(3, 11, 28, 0.96) 0%, rgba(3, 11, 28, 0.86) 35%, rgba(3, 11, 28, 0.16) 66%, rgba(3, 11, 28, 0.2) 100%),
            linear-gradient(180deg, rgba(3, 11, 28, 0.08), rgba(3, 11, 28, 0.7)),
            url('{{ asset('images/bikube/home/set1/img-05.png') }}');
        background-size: cover;
        background-position: center right;
        overflow: hidden;
        position: relative;
    }

    .bk-hero-copy {
        padding: 0;
        width: min(900px, 56%);
        position: relative;
        z-index: 1;
    }

    .bk-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 12px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 700;
        color: #def0ff;
        border: 1px solid rgba(169, 203, 247, 0.38);
        background: rgba(8, 23, 48, 0.8);
        margin-bottom: 10px;
    }

    .bk-pin {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: #9bea16;
        box-shadow: 0 0 0 4px rgba(155, 234, 22, .15);
        display: inline-block;
    }

    .bk-flag {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 24px;
        height: 18px;
        border-radius: 999px;
        background: linear-gradient(90deg, #ba1c2b 0 28%, #fff 28% 35%, #00205b 35% 65%, #fff 65% 72%, #ba1c2b 72%);
        color: transparent;
        font-size: 0;
    }

    .bk-hero-copy h1 {
        margin: 0;
        font-size: clamp(32px, 2.45vw, 44px);
        line-height: 1.08;
        font-weight: 850;
        letter-spacing: -0.01em;
        color: #f7fbff;
    }

    .bk-hero-copy h1 span {
        color: #b8f829;
    }

    .bk-hero-copy h1::after {
        content: "";
        display: block;
        width: 220px;
        height: 5px;
        margin-top: 8px;
        border-radius: 999px;
        background: linear-gradient(90deg, #9ada14, rgba(154, 218, 20, 0));
    }

    .bk-hero-copy p {
        margin: 12px 0 0;
        color: #b9d2ee;
        font-size: 15px;
        line-height: 1.4;
        max-width: 610px;
    }

    .bk-hero-actions {
        display: flex;
        gap: 10px;
        margin-top: 14px;
        flex-wrap: wrap;
    }

    .bk-kpis {
        margin-top: 16px;
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
        max-width: 700px;
    }

    .bk-kpis > div {
        background: rgba(8, 24, 49, 0.78);
        border: 1px solid rgba(160, 195, 243, 0.2);
        border-radius: 12px;
        padding: 10px 12px;
        display: grid;
        gap: 4px;
    }

    .bk-kpis strong {
        color: #c8f942;
        font-size: 18px;
        line-height: 1;
    }

    .bk-kpis span {
        color: #c3d8f4;
        font-size: 12px;
        line-height: 1.25;
    }

    .bk-hero-art {
        display: none;
    }

    .bk-main {
        margin-top: 16px;
        display: grid;
        gap: 16px;
    }

    .bk-section {
        border: 1px solid rgba(130, 168, 225, 0.18);
        border-radius: 16px;
        background: rgba(7, 20, 45, 0.68);
        padding: 18px;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow: hidden;
    }

    .bk-section-head h2,
    .bk-row-head h2 {
        margin: 0;
        font-size: clamp(24px, 2.3vw, 34px);
        line-height: 1.05;
        font-weight: 820;
        color: #f2f8ff;
    }

    .bk-section-head p,
    .bk-row-head p {
        margin: 8px 0 0;
        color: #a8c3e2;
        font-size: 15px;
    }

    .bk-categories-grid {
        margin-top: 14px;
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
        min-width: 0;
    }

    .bk-category-card {
        position: relative;
        border-radius: 12px;
        min-height: 138px;
        padding: 12px;
        min-width: 0;
        width: 100%;
        text-decoration: none;
        color: #f3f8ff;
        overflow: hidden;
        border: 1px solid rgba(159, 194, 241, 0.18);
        background-image:
            linear-gradient(146deg, rgba(6, 20, 43, 0.28), rgba(6, 20, 43, 0.9)),
            var(--bg);
        background-size: cover;
        background-position: center;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform .18s ease, border-color .18s ease;
    }

    .bk-category-card:hover {
        transform: translateY(-3px);
        border-color: rgba(167, 245, 44, 0.62);
    }

    .bk-category-num { font-size: 13px; color: #d9ecff; }
    .bk-category-title { font-size: clamp(17px, 1.32vw, 22px); line-height: 1.06; font-weight: 720; max-width: 85%; }
    .bk-card-arrow {
        position: absolute;
        right: 10px;
        bottom: 10px;
        width: 30px;
        height: 30px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(8, 24, 49, .75);
        color: #d9ff55;
        border: 1px solid rgba(163, 240, 33, .36);
        font-size: 15px;
    }

    .bk-row-head {
        display: flex;
        align-items: end;
        justify-content: space-between;
        gap: 16px;
    }

    .bk-row-nav { display: inline-flex; gap: 8px; }
    .bk-row-nav button {
        width: 34px;
        height: 34px;
        border-radius: 999px;
        border: 1px solid rgba(160, 194, 239, 0.25);
        color: #d8eafc;
        background: rgba(5, 17, 40, 0.72);
        cursor: pointer;
        font-size: 18px;
    }

    .bk-horizontal {
        margin-top: 12px;
        display: grid;
        grid-auto-flow: column;
        grid-auto-columns: minmax(180px, 1fr);
        gap: 10px;
        overflow-x: auto;
        overflow-y: hidden;
        scroll-behavior: smooth;
        padding-bottom: 6px;
        max-width: 100%;
        -webkit-overflow-scrolling: touch;
    }

    .bk-horizontal::-webkit-scrollbar { height: 8px; }
    .bk-horizontal::-webkit-scrollbar-thumb { background: rgba(135, 170, 214, 0.33); border-radius: 999px; }

    .bk-scenario-card {
        min-height: 170px;
        border-radius: 12px;
        border: 1px solid rgba(156, 192, 245, 0.22);
        padding: 12px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        text-decoration: none;
        color: #f4f9ff;
        background-image:
            linear-gradient(166deg, rgba(4, 16, 36, .2), rgba(4, 16, 36, .88)),
            var(--bg);
        background-size: cover;
        background-position: center;
    }

    .bk-scenario-card span { font-size: clamp(16px, 1.35vw, 20px); line-height: 1.08; font-weight: 760; max-width: 190px; }
    .bk-scenario-card em {
        align-self: flex-start;
        font-style: normal;
        border-radius: 999px;
        padding: 6px 12px;
        background: rgba(161, 232, 39, .18);
        border: 1px solid rgba(161, 232, 39, .55);
        color: #cfff5f;
        font-size: 12px;
        font-weight: 700;
    }

    .bk-steps {
        margin-top: 12px;
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 22px;
        align-items: center;
        border: 1px solid rgba(146, 184, 236, .18);
        border-radius: 12px;
        background:
            linear-gradient(180deg, rgba(7, 21, 47, .72), rgba(4, 14, 33, .78)),
            radial-gradient(65% 120% at 35% 50%, rgba(99, 185, 36, .08), transparent 62%);
        padding: 18px 18px;
    }

    .bk-steps article {
        position: relative;
        display: grid;
        grid-template-columns: 58px minmax(0, 1fr);
        gap: 14px;
        align-items: center;
        min-width: 0;
    }

    .bk-steps article:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 50%;
        right: -18px;
        width: 28px;
        border-top: 2px dotted rgba(171, 239, 44, .72);
        transform: translateY(-50%);
    }

    .bk-steps article:not(:last-child)::before {
        content: "";
        position: absolute;
        top: 50%;
        right: -21px;
        width: 7px;
        height: 7px;
        border-top: 2px solid rgba(171, 239, 44, .82);
        border-right: 2px solid rgba(171, 239, 44, .82);
        transform: translateY(-50%) rotate(45deg);
    }

    .bk-step-icon {
        width: 58px;
        height: 58px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #b8f829;
        background:
            radial-gradient(circle at 35% 28%, rgba(184, 248, 41, .28), transparent 42%),
            rgba(42, 78, 18, .72);
        border: 1px solid rgba(184, 248, 41, .34);
        box-shadow: inset 0 0 0 6px rgba(4, 16, 35, .42), 0 0 28px rgba(136, 218, 20, .14);
    }

    .bk-step-icon svg {
        width: 29px;
        height: 29px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .bk-steps h3 {
        margin: 0;
        font-size: clamp(15px, 1.05vw, 18px);
        color: #f4fbff;
        line-height: 1.12;
    }

    .bk-steps p { margin: 5px 0 0; color: #a8c4e3; font-size: 13px; line-height: 1.32; }

    .bk-benefits {
        margin-top: 12px;
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 10px;
        border: 1px solid rgba(146, 184, 236, .18);
        border-radius: 12px;
        background:
            linear-gradient(180deg, rgba(7, 21, 47, .74), rgba(4, 14, 33, .82)),
            radial-gradient(70% 130% at 45% 40%, rgba(91, 166, 48, .08), transparent 62%);
        padding: 10px;
    }

    .bk-benefits article {
        display: grid;
        grid-template-columns: 42px minmax(0, 1fr);
        gap: 10px;
        align-items: start;
        border: 1px solid rgba(157, 194, 246, 0.13);
        background:
            linear-gradient(145deg, rgba(14, 31, 57, .82), rgba(5, 17, 38, .86));
        border-radius: 9px;
        padding: 12px;
        min-height: 104px;
        min-width: 0;
    }

    .bk-benefit-icon {
        width: 39px;
        height: 39px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #b8f829;
        border-radius: 10px;
        background: rgba(36, 72, 22, .42);
        box-shadow: inset 0 0 0 1px rgba(184, 248, 41, .18), 0 0 22px rgba(121, 215, 20, .08);
    }

    .bk-benefits article:nth-child(3n+1) .bk-benefit-icon,
    .bk-benefits article:nth-child(4) .bk-benefit-icon {
        color: #f7b52c;
        background: rgba(99, 67, 17, .36);
        box-shadow: inset 0 0 0 1px rgba(247, 181, 44, .18), 0 0 22px rgba(247, 181, 44, .08);
    }

    .bk-benefit-icon svg {
        width: 27px;
        height: 27px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .bk-benefits h3 { margin: 0; font-size: clamp(14px, .98vw, 17px); line-height: 1.14; color: #f5fbff; }
    .bk-benefits p { margin: 7px 0 0; color: #9fbcdc; font-size: 12px; line-height: 1.35; }

    .bk-split-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        min-width: 0;
    }

    .bk-banner {
        min-height: 222px;
        border-radius: 14px;
        border: 1px solid rgba(155, 192, 247, 0.2);
        padding: 16px;
        min-width: 0;
        text-decoration: none;
        color: #f6fbff;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
        background-size: cover;
        background-position: center;
    }

    .bk-banner::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(162deg, rgba(4, 16, 36, .12), rgba(4, 16, 36, .86));
        pointer-events: none;
    }

    .bk-banner * { position: relative; z-index: 1; }
    .bk-banner h3 { margin: 0; font-size: clamp(20px, 1.8vw, 28px); line-height: 1.08; max-width: 66%; }
    .bk-banner p { margin: 8px 0 0; color: #d1e4f8; font-size: 14px; max-width: 58%; line-height: 1.35; }
    .bk-banner-image-ready h3,
    .bk-banner-image-ready p {
        display: none;
    }
    .bk-banner-image-ready {
        justify-content: flex-end;
    }
    .bk-banner span {
        align-self: flex-start;
        padding: 9px 14px;
        border-radius: 10px;
        background: rgba(8, 24, 49, .8);
        border: 1px solid rgba(170, 241, 43, .45);
        color: #d6ff59;
        font-size: 13px;
        font-weight: 700;
    }

    .bk-banner-purple { background-image: linear-gradient(135deg, rgba(94, 45, 184, .5), rgba(18, 41, 93, .35)), url('{{ asset('images/bikube/home/v2/category-classifieds.jpg') }}'); }
    .bk-banner-orange { background-image: linear-gradient(135deg, rgba(167, 83, 11, .42), rgba(29, 54, 101, .22)), url('{{ asset('images/bikube/home/v2/banner-roadside.png') }}'); }
    .bk-banner-blue { background-image: linear-gradient(135deg, rgba(17, 64, 168, .45), rgba(21, 74, 154, .2)), url('{{ asset('images/bikube/home/v2/banner-it.png') }}'); }
    .bk-banner-food { background-image: linear-gradient(135deg, rgba(155, 96, 15, .38), rgba(31, 62, 106, .22)), url('{{ asset('images/bikube/home/v2/banner-glf-mat.png') }}'); }
    .bk-banner-business { background-image: linear-gradient(135deg, rgba(24, 97, 155, .38), rgba(19, 52, 99, .2)), url('{{ asset('images/bikube/home/v2/banner-business.png') }}'); }
    .bk-banner-partner { background-image: linear-gradient(135deg, rgba(51, 126, 42, .35), rgba(19, 52, 99, .2)), url('{{ asset('images/bikube/home/v2/banner-partners.png') }}'); }

    .bk-control {
        display: grid;
        grid-template-columns: minmax(320px, 1.08fr) minmax(0, 2fr);
        gap: 12px;
        align-items: stretch;
    }

    .bk-control-left {
        border: 1px solid rgba(153, 188, 234, .2);
        border-radius: 12px;
        background: linear-gradient(170deg, rgba(8, 23, 49, .9), rgba(5, 16, 37, .92));
        padding: 18px;
        display: grid;
        align-content: start;
        gap: 12px;
    }

    .bk-control-left h3 {
        margin: 0;
        font-size: clamp(26px, 2.3vw, 36px);
        line-height: 1.05;
        color: #f2f8ff;
    }

    .bk-control-left p {
        margin: 0;
        color: #a8c4e3;
        font-size: 15px;
        line-height: 1.4;
    }

    .bk-store-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }

    .bk-store-btn {
        text-decoration: none;
        color: #f5fbff;
        font-size: 13px;
        font-weight: 700;
        border: 1px solid rgba(151, 185, 232, .38);
        background: rgba(8, 23, 49, .78);
        border-radius: 10px;
        padding: 10px 14px;
        display: inline-flex;
        align-items: center;
    }

    .bk-store-btn:hover {
        border-color: rgba(185, 248, 56, .55);
        color: #d8ff5f;
    }

    .bk-qr {
        width: 52px;
        height: 52px;
        border-radius: 8px;
        border: 1px solid rgba(151, 185, 232, .4);
        background:
            linear-gradient(45deg, rgba(255,255,255,.15) 25%, transparent 25%, transparent 75%, rgba(255,255,255,.15) 75%),
            linear-gradient(45deg, rgba(255,255,255,.15) 25%, transparent 25%, transparent 75%, rgba(255,255,255,.15) 75%),
            #0a1b3a;
        background-position: 0 0, 6px 6px;
        background-size: 12px 12px;
        color: #e5f1ff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .08em;
    }

    .bk-control-right {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        min-width: 0;
    }

    .bk-control-card {
        border-radius: 12px;
        border: 1px solid rgba(150, 185, 233, .22);
        background-image:
            linear-gradient(180deg, rgba(7, 22, 48, .08), rgba(7, 22, 48, .52)),
            var(--bg);
        background-size: cover;
        background-position: center;
        min-height: 208px;
        overflow: hidden;
    }

    .bk-control-phone { background-position: center top; }
    .bk-control-map { background-position: center top; }
    .bk-control-panel { background-position: center center; }

    .bk-footer {
        margin-top: 16px;
        border: 1px solid rgba(130, 168, 225, 0.16);
        border-radius: 16px;
        background: rgba(5, 16, 37, 0.85);
        padding: 18px;
        margin-bottom: 16px;
    }

    .bk-footer-grid {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr 1fr;
        gap: 18px;
        min-width: 0;
    }

    .bk-logo-footer { font-size: 26px; margin-bottom: 10px; }

    .bk-footer h4 { margin: 4px 0 10px; font-size: 18px; color: #f4fbff; }
    .bk-footer p { margin: 0; color: #a6c2e1; line-height: 1.5; font-size: 14px; max-width: 520px; }
    .bk-footer a, .bk-footer span {
        display: block;
        text-decoration: none;
        color: #c7ddf5;
        font-size: 14px;
        line-height: 1.7;
    }
    .bk-footer a:hover { color: #ceff5e; }

    .bk-footer-bottom {
        border-top: 1px solid rgba(150, 185, 233, .2);
        margin-top: 14px;
        padding-top: 10px;
        display: flex;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        color: #99b7d9;
        font-size: 13px;
    }

    .bk-footer-bottom div {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }

    .bk-footer-bottom a { display: inline; line-height: 1; }

    @media (max-width: 1080px) {
        .bk-menu { display: none; }
        .bk-hero-copy { width: min(680px, 60%); }
        .bk-categories-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .bk-benefits { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .bk-control { grid-template-columns: 1fr; }
        .bk-control-right { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .bk-steps {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 28px;
        }
        .bk-steps article:nth-child(2)::after,
        .bk-steps article:nth-child(2)::before {
            display: none;
        }
    }

    @media (max-width: 860px) {
        .bk-nav { padding: 12px; }
        .bk-logo { font-size: 24px; }
        .bk-nav-actions { width: 100%; justify-content: flex-end; }
        .bk-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .bk-categories-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .bk-split-grid { grid-template-columns: 1fr; }
        .bk-benefits { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .bk-control-right { grid-template-columns: 1fr 1fr; }
        .bk-footer-grid { grid-template-columns: 1fr; }
        .bk-banner p { max-width: 100%; }
        .bk-search { display: none; }
        .bk-hero {
            min-height: auto;
            padding: 24px 16px;
            background-position: center;
        }
        .bk-hero-copy {
            width: 100%;
        }
        .bk-steps {
            grid-template-columns: 1fr;
            padding: 16px;
        }
        .bk-steps article:not(:last-child)::after {
            top: auto;
            right: auto;
            left: 29px;
            bottom: -16px;
            width: 1px;
            height: 14px;
            border-top: 0;
            border-left: 2px dotted rgba(171, 239, 44, .72);
            transform: none;
        }
        .bk-steps article:not(:last-child)::before {
            display: none;
        }
    }

    @media (max-width: 560px) {
        .bk-header, .bk-main, .bk-footer { width: calc(100% - 16px); }
        .bk-hero { padding: 12px; }
        .bk-hero-copy h1 { font-size: 35px; }
        .bk-hero-copy p { font-size: 16px; }
        .bk-category-title { font-size: 18px; }
        .bk-section-head h2, .bk-row-head h2 { font-size: 29px; }
        .bk-benefits { grid-template-columns: 1fr; }
        .bk-control-right { grid-template-columns: 1fr; }
        .bk-control-card { min-height: 180px; }
        .bk-benefits article {
            min-height: auto;
        }
    }
</style>

@include('components.cookie-consent')
</body>
</html>
