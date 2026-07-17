<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0" />
    <title>Переезд под ключ — BiKuBe Narvik</title>
    <meta name="description" content="Small moving help in Narvik/Ballangen by manual quote. Scope, capacity and price are confirmed before any order." />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body>
@php
$checkoutUrl = '/services/moving-home/request';
$benefits = [
    ['title' => 'Ручная проверка', 'text' => 'Объём, доступность и ограничения проверяются перед подтверждением.'],
    ['title' => 'Индивидуальная смета', 'text' => 'Цена определяется вручную после уточнения объёма, лестниц и транспорта.'],
    ['title' => 'Аккуратность и забота',   'text' => 'Упаковка, маркировка, защита мебели и техники.'],
    ['title' => 'Точно в срок',            'text' => 'Планируем окна, подъезд, лифт и маршрут заранее.'],
    ['title' => 'Ограниченный пилот', 'text' => 'Страхование и специальные грузовые работы не заявлены без отдельной проверки.'],
];
$steps = [
    ['n' => '01', 'title' => 'Заявка и расчёт',     'text' => 'Вы оставляете заявку, мы уточняем детали и рассчитываем стоимость.'],
    ['n' => '02', 'title' => 'Планирование',         'text' => 'Согласовываем дату, время и список необходимых услуг.'],
    ['n' => '03', 'title' => 'Упаковка и разборка', 'text' => 'Аккуратно упаковываем вещи, разберём мебель при необходимости.'],
    ['n' => '04', 'title' => 'Погрузка и перевозка','text' => 'Бережно погрузим и доставим ваши вещи на новый адрес.'],
    ['n' => '05', 'title' => 'Разгрузка и сборка',  'text' => 'Распакуем, соберём мебель и расставим всё по местам.'],
    ['n' => '06', 'title' => 'Вы счастливы 😊',     'text' => 'Вы принимаете работу — мы убеждаемся, что всё идеально.'],
];
;
;
@endphp

<div class="mv-page" x-data="{ goCheckout() { window.location.href = '{{ $checkoutUrl }}'; } }">

    <header class="mv-nav">
        <a class="mv-brand" href="/" aria-label="BiKuBe">
            <span class="mv-brand-mark">B</span>
            <span><strong>BiKuBe</strong><em>For life, not ads.</em></span>
        </a>
        <nav class="mv-links" aria-label="Moving navigation">
            <a href="#services">Услуги</a>
            <a href="#process">Как работаем</a>
            <a href="#prices">Пакеты</a>
            <a href="#contact">Поддержка</a>
        </nav>
        <div class="mv-actions">
            <span>NO</span>
            @auth
                <a class="mv-btn mv-btn-soft" href="/admin">Кабинет</a>
            @else
                <a class="mv-btn mv-btn-soft" href="/login">Войти</a>
            @endauth
            <a class="mv-btn mv-btn-primary" href="{{ $checkoutUrl }}">Создать заказ</a>
        </div>
    </header>

    <section class="mv-hero">
        <div class="mv-wrap mv-hero-grid">
            <div class="mv-hero-copy">
                <p class="mv-crumbs"><a href="/">Главная</a> &rsaquo; <a href="/services/moving">Переезд</a> &rsaquo; Помощь с небольшим переездом</p>
                <h1>Помощь с небольшим переездом <span>Только после ручной оценки</span></h1>
                <p class="mv-lead">Опишите небольшую перевозку или помощь с вещами. Мы вручную проверим объём, маршрут, лестницы, доступность исполнителя и цену до подтверждения.</p>

                <form class="mv-estimator" @submit.prevent="goCheckout">
                    <h2>Рассчитайте стоимость переезда</h2>
                    <div class="mv-field-grid">
                        <label><span>Откуда</span><input x-model="form.from" placeholder="Narvik, Norway"></label>
                        <label><span>Куда</span><input x-model="form.to" placeholder="Введите адрес"></label>
                        <label><span>Дата переезда</span><input x-model="form.date" type="date"></label>
                        <label><span>Тип переезда</span>
                            <select x-model="form.type">
                                <option>Квартира</option>
                                <option>Дом</option>
                                <option>Офис</option>
                                <option>Один крупный предмет</option>
                            </select>
                        </label>
                        <label><span>Площадь жилья</span>
                            <select x-model.number="form.size">
                                <option value="35">до 35 m²</option>
                                <option value="55" selected>35–55 m²</option>
                                <option value="85">55–85 m²</option>
                                <option value="120">85+ m²</option>
                            </select>
                        </label>
                        <label><span>Доп. услуги</span>
                            <select x-model="form.extra">
                                <option value="none">Выбрано 0</option>
                                <option value="pack">Упаковка</option>
                                <option value="full">Упаковка + сборка</option>
                            </select>
                        </label>
                    </div>
                    <div class="mv-estimate-row">
                        <strong><span x-text="estimate.toLocaleString('ru-RU')"></span> NOK</strong>
                        <button class="mv-btn mv-btn-primary" type="submit">Рассчитать стоимость →</button>
                    </div>
                    <small>Бесплатно и без обязательств</small>
                </form>
            </div>

            <div class="mv-visual">
                <img src="{{ asset('images/bikube/home/v2/category-delivery.jpg') }}" alt="BiKuBe Moving">
                <div class="mv-region">
                    <span class="mv-pin"></span>
                    Работаем в вашем регионе<br><strong>Narvik, Ballangen и окрестности</strong>
                </div>
            </div>
        </div>
    </section>

    <section id="services" class="mv-wrap mv-panel mv-benefits">
        <h2>Почему выбирают BiKuBe для переезда</h2>
        <div class="mv-benefit-grid">
            @foreach($benefits as $i => $benefit)
                <article>
                    <span class="mv-icon-wrap">
                        @if($i === 0)
                            <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21c1.5-4 4-6 7-6s5.5 2 7 6"/><path d="m16 11 2 2 4-4"/></svg>
                        @elseif($i === 1)
                            <svg viewBox="0 0 24 24"><path d="M7 21h10M12 3v18M8 7h8M6 10l-3 6h6zm12 0-3 6h6z"/></svg>
                        @elseif($i === 2)
                            <svg viewBox="0 0 24 24"><path d="m21 9-9-7-9 7v11a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2z"/><path d="M9 22V12h6v10"/></svg>
                        @elseif($i === 3)
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                        @else
                            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        @endif
                    </span>
                    <h3>{{ $benefit['title'] }}</h3>
                    <p>{{ $benefit['text'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section id="process" class="mv-wrap mv-panel mv-process">
        <h2>Как проходит переезд под ключ</h2>
        <div class="mv-step-grid">
            @foreach($steps as $step)
                <article>
                    <b>{{ $step['n'] }}</b>
                    <h3>{{ $step['title'] }}</h3>
                    <p>{{ $step['text'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section id="quote" class="mv-wrap mv-price-layout">
        <div class="mv-panel mv-packages">
            <h2>Что проверяется перед подтверждением</h2>
            <div class="mv-package-grid">
                <article><h3>Объём и предметы</h3><p>Уточняем размер, вес и безопасную переноску.</p><strong>Ручная оценка</strong></article>
                <article><h3>Маршрут и доступ</h3><p>Проверяем этажи, лифт, парковку и транспорт.</p><strong>Ручная оценка</strong></article>
                <article><h3>Цена и время</h3><p>Смета и время предлагаются до подтверждения.</p><strong>Без автоматической оплаты</strong></article>
            </div>
        </div>
        <aside class="mv-panel mv-extra">
            <img src="{{ asset('images/bikube/home/v2/category-moving.jpg') }}" alt="Small moving help">
            <h2>Границы V1</h2>
            <ul><li>Нет опасных грузов</li><li>Нет заявлений о страховке</li><li>Нет фиксированных пакетов</li><li>Нет автоматической оплаты</li></ul>
            <a href="{{ $checkoutUrl }}">Запросить ручную смету →</a>
        </aside>
    </section>

    <section id="contact" class="mv-wrap mv-help">
        <div>
            <span class="mv-call-icon">
                <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1.27h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.91a16 16 0 0 0 6 6l.91-.91a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21.73 16.27z"/></svg>
            </span>
            <div>
                <h2>Нужна помощь с переездом?</h2>
                <p>Опишите задачу в форме. BiKuBe ответит только после проверки доступности и безопасного объёма работ.</p>
            </div>
        </div>
        <a class="mv-btn mv-btn-soft" href="tel:+4773245678">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:8px"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1.27h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.91a16 16 0 0 0 6 6l.91-.91a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21.73 16.27z"/></svg>
            Написать support
        </a>
        <a class="mv-btn mv-btn-primary" href="{{ $checkoutUrl }}">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:8px"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            Запросить смету
        </a>
    </section>

    <section class="mv-wrap mv-stats">
        <article><div><strong>V1</strong><span>контролируемый пилот</span></div></article>
        <article><div><strong>Ручная смета</strong><span>до подтверждения</span></div></article>
        <article><div><strong>Нет оплаты из формы</strong><span>без автоматического резервирования</span></div></article>
        <article><div><strong>По доступности</strong><span>без обещания срока</span></div></article>
        <article><div><strong>Narvik</strong><span>Ballangen и окрестности</span></div></article>
    </section>

</div>

<style>
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;padding:0;max-width:100%;overflow-x:hidden}
.mv-page{--bg:#04111f;--panel:#0a1a2a;--line:#263a50;--text:#f7fbff;--muted:#a9bacb;--lime:#b9f21d;
    background:radial-gradient(circle at 70% 0,rgba(91,124,43,.18),transparent 30%),var(--bg);
    color:var(--text);
    font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;
    overflow-x:hidden;-webkit-font-smoothing:antialiased}
.mv-wrap{max-width:1360px;margin:0 auto;padding:0 28px}

/* NAV */
.mv-nav{position:sticky;top:0;z-index:40;display:flex;align-items:center;gap:28px;min-height:72px;padding:0 48px;
    background:rgba(3,13,24,.9);border-bottom:1px solid rgba(134,160,184,.18);backdrop-filter:blur(16px)}
.mv-brand{display:flex;align-items:center;gap:12px;color:#fff;text-decoration:none}
.mv-brand-mark{width:42px;height:42px;border:1.5px solid var(--lime);border-radius:10px;display:grid;place-items:center;
    color:var(--lime);font-weight:950;font-size:18px;box-shadow:0 0 18px rgba(185,242,29,.22)}
.mv-brand strong{display:block;font-size:24px;line-height:1}
.mv-brand em{display:block;font-size:10px;color:#aebccc;font-style:normal}
.mv-links{display:flex;gap:28px;margin-left:auto}
.mv-links a{color:#d7e3ee;text-decoration:none;font-size:14px;font-weight:600}
.mv-links a:hover{color:var(--lime)}
.mv-actions{display:flex;align-items:center;gap:12px}
.mv-actions span{color:#d7e3ee;font-size:14px;font-weight:700;cursor:pointer}

.mv-btn{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 22px;
    border-radius:8px;border:1px solid transparent;text-decoration:none;font-weight:700;
    font-size:14px;color:var(--text);background:transparent;cursor:pointer;transition:all .2s ease}
.mv-btn-primary{background:var(--lime);color:#101900;border-color:var(--lime);box-shadow:0 0 26px rgba(185,242,29,.2)}
.mv-btn-primary:hover{filter:brightness(1.08)}
.mv-btn-soft{border-color:rgba(198,218,236,.34);background:rgba(9,23,38,.66)}
.mv-btn-soft:hover{border-color:rgba(185,242,29,.5);color:var(--lime)}

/* HERO */
.mv-hero{position:relative;padding:34px 0 28px}
.mv-hero::before{content:'';position:absolute;inset:0;background:linear-gradient(90deg,#04111f 0%,rgba(4,17,31,.96) 37%,rgba(4,17,31,.5) 100%)}
.mv-hero-grid{position:relative;z-index:1;display:grid;grid-template-columns:.9fr 1.1fr;gap:40px;align-items:center;min-height:650px}
.mv-crumbs{color:#8fa2b6;font-size:13px;margin:0 0 20px}
.mv-crumbs a{color:#8fa2b6;text-decoration:none}
.mv-crumbs a:hover{color:var(--lime)}
.mv-hero h1{font-size:clamp(42px,5vw,72px);line-height:.96;margin:0 0 18px;letter-spacing:-.02em;font-weight:880}
.mv-hero h1 span{display:block;color:var(--lime)}
.mv-lead{max-width:620px;color:#d7e3ee;font-size:18px;line-height:1.5;margin:0 0 22px}

.mv-estimator{max-width:560px;border:1px solid rgba(133,161,187,.32);
    background:linear-gradient(180deg,rgba(17,31,49,.92),rgba(8,20,34,.96));
    border-radius:14px;padding:20px;box-shadow:0 24px 80px rgba(0,0,0,.28)}
.mv-estimator h2{font-size:19px;margin:0 0 14px;font-weight:760}
.mv-field-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.mv-estimator label{display:block;border:1px solid rgba(151,174,197,.24);border-radius:10px;
    padding:10px 12px;background:rgba(255,255,255,.03);cursor:pointer}
.mv-estimator label span{display:block;color:#8fa2b6;font-size:11px;margin-bottom:4px;font-weight:600}
.mv-estimator input,.mv-estimator select{width:100%;border:0;background:transparent;color:#fff;
    outline:0;font-weight:700;font-size:14px}
.mv-estimator select option{background:#071626}
.mv-estimate-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:14px 0 10px}
.mv-estimate-row strong{font-size:28px;color:#fff;font-weight:820}
.mv-estimator small{color:#7a8fa0;font-size:12px}

.mv-visual{position:relative;min-height:600px;border-radius:34% 0 0 34%;overflow:hidden;box-shadow:inset 0 0 0 1px rgba(255,255,255,.08),0 35px 90px rgba(0,0,0,.35)}
.mv-visual::after{content:'';position:absolute;inset:0;background:linear-gradient(90deg,rgba(4,17,31,.4),transparent 50%,rgba(4,17,31,.2))}
.mv-visual img{width:100%;height:100%;min-height:600px;object-fit:cover;filter:saturate(1.08) contrast(1.05);display:block}
.mv-region{position:absolute;z-index:2;left:6%;bottom:8%;padding:16px 20px;border-radius:12px;
    background:rgba(9,23,38,.88);border:1px solid rgba(174,196,216,.2);color:#d9e7f4;font-size:14px;
    line-height:1.5;display:flex;gap:12px;align-items:center}
.mv-region strong{color:#fff;display:block}
.mv-pin{width:10px;height:10px;border-radius:999px;background:var(--lime);
    box-shadow:0 0 0 4px rgba(185,242,29,.2);flex-shrink:0}

/* PANELS */
.mv-panel{border:1px solid rgba(133,161,187,.24);background:linear-gradient(180deg,rgba(12,29,47,.9),rgba(7,19,32,.96));
    border-radius:16px;box-shadow:0 18px 60px rgba(0,0,0,.16)}
.mv-panel h2{margin:0 0 20px;text-align:center;font-size:clamp(22px,2.2vw,30px);font-weight:820}

.mv-benefits{padding:22px 22px 24px;margin-top:8px}
.mv-benefit-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:14px}
.mv-benefit-grid article{padding:22px 18px;border:1px solid rgba(149,174,198,.2);border-radius:12px;
    text-align:center;background:rgba(255,255,255,.02);transition:border-color .2s ease}
.mv-benefit-grid article:hover{border-color:rgba(185,242,29,.4)}
.mv-icon-wrap{display:flex;width:52px;height:52px;border-radius:999px;border:1.5px solid var(--lime);
    margin:0 auto 14px;align-items:center;justify-content:center;
    background:rgba(185,242,29,.08);box-shadow:0 0 18px rgba(185,242,29,.12)}
.mv-icon-wrap svg{width:24px;height:24px;fill:none;stroke:var(--lime);stroke-width:1.8;
    stroke-linecap:round;stroke-linejoin:round}
.mv-benefit-grid h3{font-size:16px;margin:0 0 8px;line-height:1.2}
.mv-benefit-grid p{font-size:13px;line-height:1.45;color:var(--muted);margin:0}

/* STEPS */
.mv-process{padding:22px 22px 24px;margin-top:16px}
.mv-step-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:1px;
    background:rgba(133,161,187,.18);border-radius:12px;overflow:hidden}
.mv-step-grid article{padding:20px 16px;background:linear-gradient(180deg,rgba(255,255,255,.05),rgba(255,255,255,.02));
    position:relative}
.mv-step-grid article:not(:last-child)::after{content:'→';position:absolute;right:-1px;top:22px;
    color:var(--lime);font-size:14px;background:rgba(7,19,32,.96);padding:0 2px;z-index:1}
.mv-step-grid b{display:inline-block;color:var(--lime);font-size:11px;font-weight:700;
    margin-bottom:26px;letter-spacing:.06em}
.mv-step-grid h3{font-size:15px;margin:0 0 8px;line-height:1.2;font-weight:720}
.mv-step-grid p{margin:0;color:var(--muted);font-size:12px;line-height:1.4}

/* PRICES */
.mv-price-layout{display:grid;grid-template-columns:1.9fr 1fr;gap:16px;margin-top:18px}
.mv-packages{padding:22px}
.mv-package-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.mv-package-grid article{position:relative;padding:22px;border:1px solid rgba(149,174,198,.26);
    border-radius:14px;background:rgba(7,19,32,.72);cursor:pointer;transition:transform .22s,border-color .22s}
.mv-package-grid article:hover{transform:translateY(-3px);border-color:rgba(185,242,29,.4)}
.mv-package-grid article.is-active{border-color:var(--lime);transform:translateY(-4px)}
.mv-package-grid mark{position:absolute;right:14px;top:14px;border-radius:999px;
    background:var(--lime);color:#152000;padding:4px 10px;font-size:11px;font-weight:800}
.mv-package-grid h3{margin:0 0 6px;font-size:18px}
.mv-package-grid>article>p{color:var(--muted);margin:0 0 14px;font-size:13px}
.mv-package-grid strong{display:block;font-size:28px;font-weight:820;margin-bottom:14px}
.mv-package-grid ul,.mv-extra ul{list-style:none;padding:0;margin:0 0 20px;display:grid;gap:8px;color:#dce8f3}
.mv-package-grid li,.mv-extra li{font-size:13px;display:flex;gap:7px}
.mv-package-grid li::before,.mv-extra li::before{content:'✓';color:var(--lime);flex-shrink:0;font-weight:800}

.mv-extra{padding:18px;display:flex;flex-direction:column}
.mv-extra img{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:12px;margin-bottom:16px}
.mv-extra h2{text-align:left;font-size:20px;margin:0 0 14px}
.mv-extra a{color:var(--lime);font-weight:700;text-decoration:none;font-size:14px;margin-top:auto}
.mv-extra a:hover{text-decoration:underline}

/* HELP */
.mv-help{margin-top:18px;border:1px solid rgba(185,242,29,.55);border-radius:16px;padding:28px 32px;
    display:flex;align-items:center;gap:28px;flex-wrap:wrap;
    background:linear-gradient(90deg,rgba(12,29,47,.96),rgba(7,19,32,.96))}
.mv-help>div{display:flex;align-items:center;gap:20px;flex:1 1 300px}
.mv-call-icon{width:58px;height:58px;border-radius:999px;border:1.5px solid var(--lime);
    display:flex;align-items:center;justify-content:center;flex-shrink:0;
    background:rgba(185,242,29,.1)}
.mv-call-icon svg{width:26px;height:26px;fill:none;stroke:var(--lime);stroke-width:1.8;
    stroke-linecap:round;stroke-linejoin:round}
.mv-help h2{font-size:clamp(22px,2vw,30px);margin:0 0 6px;line-height:1.1}
.mv-help p{margin:0;color:var(--muted);font-size:14px}

/* STATS */
.mv-stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:16px;padding:26px 28px 32px}
.mv-stats article{display:flex;gap:12px;align-items:center}
.mv-stats article svg{flex-shrink:0}
.mv-stats strong{font-size:22px;font-weight:820;display:block;line-height:1.1}
.mv-stats span{color:var(--muted);font-size:12px;display:block;margin-top:2px}

/* RESPONSIVE */
@media(max-width:1120px){
    .mv-links{display:none}
    .mv-hero-grid,.mv-price-layout{grid-template-columns:1fr}
    .mv-visual{border-radius:16px;min-height:360px}
    .mv-visual img{min-height:360px}
    .mv-benefit-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .mv-step-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
    .mv-step-grid article:nth-child(3)::after,.mv-step-grid article:nth-child(6)::after{display:none}
    .mv-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:720px){
    .mv-nav{position:relative;padding:16px 18px;flex-wrap:wrap}
    .mv-actions{width:100%;justify-content:flex-end}
    .mv-actions span{display:none}
    .mv-wrap{padding-inline:16px}
    .mv-hero{padding:16px 0 20px}
    .mv-hero-grid{min-height:auto;gap:20px}
    .mv-field-grid,.mv-benefit-grid,.mv-step-grid,.mv-package-grid,.mv-stats{grid-template-columns:1fr}
    .mv-hero h1{font-size:42px}
    .mv-estimate-row{flex-direction:column;align-items:flex-start}
    .mv-estimate-row .mv-btn{width:100%}
    .mv-price-layout{grid-template-columns:1fr}
    .mv-help{flex-direction:column;gap:16px}
    .mv-help>div{flex-wrap:wrap}
    .mv-step-grid article::after{display:none}
    .mv-step-grid{gap:10px;background:none}
    .mv-step-grid article{border:1px solid rgba(149,174,198,.18);border-radius:10px}
    .mv-stats article{grid-column:auto}
}
</style>
</body>
</html>
