<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0" />
    <title>Эко-утилизация в Нарвике — BiKuBe</title>
    <meta name="description" content="Вывоз мебели, техники и мусора в Narvik. Сортируем, повторно используем и перерабатываем — во благо города и природы." />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body>
@php
$whatWeTake = [
    ['title' => 'Вывоз мебели', 'text' => 'Диваны, шкафы, столы, кровати и другое', 'image' => 'https://images.unsplash.com/photo-1606744888344-493238951221?fm=jpg&q=80&w=900&auto=format&fit=crop'],
    ['title' => 'Вывоз техники', 'text' => 'Холодильники, стиральные машины, плиты, ТВ', 'image' => 'https://images.unsplash.com/photo-1630699144306-e5af29b5c236?fm=jpg&q=80&w=900&auto=format&fit=crop'],
    ['title' => 'Смешанный мусор', 'text' => 'Бытовой мусор, коробки, пластик и прочее', 'image' => 'https://images.unsplash.com/photo-1759401654832-ab2e73a14336?fm=jpg&q=80&w=900&auto=format&fit=crop'],
    ['title' => 'Садовые отходы', 'text' => 'Ветви, трава, листья, горшки, земля', 'image' => 'https://images.unsplash.com/photo-1728292411378-cdb1bdd02591?fm=jpg&q=80&w=900&auto=format&fit=crop'],
    ['title' => 'Вывоз из офисов', 'text' => 'Офисная мебель, техника, документы, архивы', 'image' => 'https://images.unsplash.com/photo-1688578735427-994ecdea3ea4?fm=jpg&q=80&w=900&auto=format&fit=crop'],
    ['title' => 'Передача на добро', 'text' => 'Вещи в хорошем состоянии — людям', 'image' => 'https://images.unsplash.com/photo-1515459961680-58264ee27219?fm=jpg&q=80&w=900&auto=format&fit=crop'],
];
$processSteps = [
    ['n' => '1', 'title' => 'Вы оставляете заявку', 'text' => 'Выберите дату, адрес и типы вещей.', 'icon' => 'calendar'],
    ['n' => '2', 'title' => 'Подтверждаем детали', 'text' => 'Уточняем объём и цену, никаких скрытых платежей.', 'icon' => 'clipboard'],
    ['n' => '3', 'title' => 'Приезжаем и забираем', 'text' => 'Пунктуальная команда, аккуратный вывоз.', 'icon' => 'truck'],
    ['n' => '4', 'title' => 'Сортируем и отчитываемся', 'text' => 'Сортировка, переработка и фото-отчёт для вас.', 'icon' => 'recycle'],
];
$pricingTiers = [
    ['key' => 'small',    'title' => 'Малый вывоз',  'note' => 'До 1 м³',                       'price' => 590,  'popular' => false, 'icon' => 'van'],
    ['key' => 'room',     'title' => 'Вывоз комнаты','note' => 'До 6 м³',                       'price' => 1590, 'popular' => true,  'icon' => 'truck-box'],
    ['key' => 'bulky',    'title' => 'Крупногабарит','note' => '1-3 предмета',                  'price' => 890,  'popular' => false, 'icon' => 'sofa'],
    ['key' => 'business', 'title' => 'Для бизнеса',  'note' => 'Индивидуально',                 'price' => 2490, 'popular' => false, 'icon' => 'building'],
];
$whyChooseUs = [
    ['title' => 'Легально и безопасно', 'text' => 'Имеем все разрешения на утилизацию в Норвегии.', 'icon' => 'shield'],
    ['title' => 'Фото-подтверждение',   'text' => 'Присылаем фото и отчёт после каждого вывоза.', 'icon' => 'camera'],
    ['title' => 'Прозрачные цены',      'text' => 'Фиксированная стоимость без скрытых доплат.', 'icon' => 'tag'],
    ['title' => 'Удобные окна',         'text' => 'Выберите удобное время с 07:00 до 21:00.', 'icon' => 'clock'],
    ['title' => 'Страхование и форма',  'text' => 'Застрахованные грузчики, аккуратный вывоз.', 'icon' => 'badge'],
];
$serviceAreas = ['Центр', 'Fagernes', 'Ankenes', 'Rombaksbotn', 'Beisfjord', 'Framnes', 'Kjøpsvik', 'Skistad', 'Bjerkvik', 'и другие'];
$faqs = [
    ['q' => 'Сколько стоит вывоз?', 'a' => 'Цена зависит от объёма и типа вещей. Малый вывоз — от 590 NOK, крупные объёмы — от 1590 NOK. Точную сумму назовём после уточнения деталей заявки.'],
    ['q' => 'Что нельзя вывозить?', 'a' => 'Не принимаем опасные отходы: химикаты, баллоны с газом, медицинские отходы, асбест. Для них в Норвегии есть отдельные пункты приёма.'],
    ['q' => 'Нужно ли мне быть дома?', 'a' => 'Нет, если вещи подготовлены и доступны (подъезд, балкон, кладовка). Договоримся об удобном формате при подтверждении заявки.'],
    ['q' => 'Как происходит оплата?', 'a' => 'Оплата онлайн после подтверждения деталей и точной стоимости — без скрытых доплат на месте.'],
];
@endphp

<div class="eco-page">
    <header class="eco-nav">
        <a class="eco-brand" href="/" aria-label="BiKuBe">
            <span class="eco-brand-mark">B</span>
            <span><strong>BiKuBe</strong><em>Smart. Clean. Green.</em></span>
        </a>
        <span class="eco-pill">🌿 Эко-сервис</span>
        <nav class="eco-links">
            <a href="#what-we-take">Услуги</a>
            <a href="#prices">Цены</a>
            <a href="#process">Как это работает</a>
            <a href="/services">О нас</a>
            <a href="/services">Для бизнеса</a>
            <a href="/services">Блог</a>
            <a href="/services">Контакты</a>
        </nav>
        <div class="eco-actions">
            <span class="eco-locale">🌐 RU ⌄</span>
            @auth
                <a class="eco-btn eco-btn-ghost" href="/admin">Кабинет</a>
            @else
                <a class="eco-btn eco-btn-ghost" href="/login">Войти</a>
            @endauth
            <a class="eco-btn eco-btn-primary" href="/login">Заказать вывоз</a>
        </div>
    </header>

    <section class="eco-hero">
        <div class="eco-hero-grid">
            <div class="eco-hero-copy">
                <span class="eco-tag">Эко-утилизация</span>
                <h1>Эко-утилизация <span>в Нарвике</span> 🌿</h1>
                <p>Забираем мебель, технику и любой мусор из дома и офиса. Сортируем, повторно используем и перерабатываем — во благо города и природы.</p>
                <div class="eco-hero-cta">
                    <a class="eco-btn eco-btn-primary eco-btn-lg" href="/login">Заказать вывоз →</a>
                    <a class="eco-btn eco-btn-ghost eco-btn-lg" href="#prices">Рассчитать цену</a>
                    <a class="eco-btn eco-btn-link" href="#process">▶ Как это работает</a>
                </div>
            </div>
            <div class="eco-hero-art" id="eco-hero-slider">
                <span class="eco-slide is-active" style="background-image:url('https://images.unsplash.com/photo-1574974671999-24b7dfbb0d53?fm=jpg&amp;q=80&amp;w=1400&amp;auto=format&amp;fit=crop')"></span>
                <span class="eco-slide" style="background-image:url('https://images.unsplash.com/photo-1758012561437-5e272eb9e1d1?fm=jpg&amp;q=80&amp;w=1400&amp;auto=format&amp;fit=crop')"></span>
                <span class="eco-slide" style="background-image:url('https://images.unsplash.com/photo-1724709253749-6d79fdb49d62?fm=jpg&amp;q=80&amp;w=1400&amp;auto=format&amp;fit=crop')"></span>
                <span class="eco-slide" style="background-image:url('https://images.unsplash.com/photo-1749324228732-5c35848efc8a?fm=jpg&amp;q=80&amp;w=1400&amp;auto=format&amp;fit=crop')"></span>
                <div class="eco-slide-dots">
                    <button class="is-active" data-slide="0" aria-label="Слайд 1"></button>
                    <button data-slide="1" aria-label="Слайд 2"></button>
                    <button data-slide="2" aria-label="Слайд 3"></button>
                    <button data-slide="3" aria-label="Слайд 4"></button>
                </div>
            </div>
        </div>
        <div class="eco-trust-strip">
            <div><span class="eco-trust-icon">⏱</span><div><strong>Вывоз в день заказа</strong><small>Быстро и удобно</small></div></div>
            <div><span class="eco-trust-icon">📋</span><div><strong>Лицензированная утилизация</strong><small>Согласно нормам Норвегии</small></div></div>
            <div><span class="eco-trust-icon">♻</span><div><strong>Reuse first</strong><small>Сначала повторное использование</small></div></div>
            <div><span class="eco-trust-icon">📍</span><div><strong>Покрываем весь Нарвик</strong><small>Центр и пригороды</small></div></div>
        </div>
    </section>

    <main class="eco-main">
        <section class="eco-section eco-reveal" id="what-we-take">
            <div class="eco-section-head">
                <div>
                    <h2>Что мы вывозим</h2>
                    <p>Работаем с частными и бизнес-клиентами.</p>
                </div>
                <a class="eco-link" href="/login">Все услуги →</a>
            </div>
            <div class="eco-take-grid">
                @foreach($whatWeTake as $item)
                    <article class="eco-take-card eco-tilt">
                        <span class="eco-take-img" style="background-image:url('{{ $item['image'] }}')"></span>
                        <h4>{{ $item['title'] }}</h4>
                        <p>{{ $item['text'] }}</p>
                        <a href="/login">Подробнее →</a>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="eco-section eco-reveal" id="process">
            <div class="eco-section-head">
                <div>
                    <h2>Как это работает</h2>
                    <p>Простой процесс в 4 шага</p>
                </div>
            </div>
            <div class="eco-process-grid">
                @foreach($processSteps as $step)
                    <div class="eco-process-card eco-tilt">
                        <span class="eco-process-icon">
                            @include('public.partials.eco-icon', ['name' => $step['icon']])
                            <span class="eco-process-badge">{{ $step['n'] }}</span>
                        </span>
                        <div>
                            <strong>{{ $step['title'] }}</strong>
                            <p>{{ $step['text'] }}</p>
                        </div>
                    </div>
                    @if (!$loop->last)<span class="eco-process-arrow">···</span>@endif
                @endforeach
            </div>
        </section>

        <section class="eco-section eco-reveal" id="prices">
            <div class="eco-section-head">
                <div>
                    <h2>Рассчитайте стоимость</h2>
                    <p>Фиксированные цены без сюрпризов.</p>
                </div>
                <a class="eco-link" href="/login">Рассчитать онлайн →</a>
            </div>
            <div class="eco-price-grid">
                @foreach($pricingTiers as $tier)
                    <article class="eco-price-card eco-tilt {{ $tier['popular'] ? 'is-popular' : '' }}">
                        @if($tier['popular'])<span class="eco-price-flag">Популярно</span>@endif
                        <span class="eco-icon-box">@include('public.partials.eco-icon', ['name' => $tier['icon']])</span>
                        <strong>{{ $tier['title'] }}</strong>
                        <p>{{ $tier['note'] }}</p>
                        <div class="eco-price-value">от {{ number_format($tier['price'], 0, ',', ' ') }} NOK</div>
                    </article>
                @endforeach
                <article class="eco-price-card eco-price-card-contact">
                    <strong>Не знаете объём?</strong>
                    <p>Пришлите фото в чат или на почту — оценим бесплатно.</p>
                    <div class="eco-contact-row">
                        <a href="https://wa.me/4745002233" class="eco-icon-circle" aria-label="WhatsApp">💬</a>
                        <a href="mailto:hei@bikube.no" class="eco-icon-circle" aria-label="Email">✉</a>
                    </div>
                </article>
            </div>
            <p class="eco-price-note">2 минуты и готово — это ориентировочные цены, точную стоимость подтвердим после уточнения деталей заявки.</p>
        </section>

        <section class="eco-impact eco-reveal eco-parallax-bg">
            <div class="eco-impact-copy">
                <h2>Наш вклад в лучшее будущее 🌿</h2>
                <p>Каждый вывоз — это меньше мусора на свалке и больше ресурсов для жизни. Следим. Считаем. Улучшаем.</p>
            </div>
            <div class="eco-impact-note">
                <p>Мы запускаем сервис в пилотном режиме в Narvik. Реальная статистика по переработке появится здесь, когда наберётся первая история вывозов.</p>
            </div>
        </section>

        <section class="eco-section eco-reveal" id="area">
            <div class="eco-area-grid">
                <div class="eco-area-copy">
                    <h2>Работаем по всему Нарвику</h2>
                    <p>Вывозим из всех районов — быстро и без ограничений.</p>
                    <a class="eco-btn eco-btn-ghost" href="/login">Проверить адрес</a>
                </div>
                <div class="eco-area-map eco-parallax-bg" style="background-image:url('https://images.unsplash.com/photo-1724709253749-6d79fdb49d62?fm=jpg&amp;q=80&amp;w=1400&amp;auto=format&amp;fit=crop')" aria-hidden="true">
                    <span class="eco-map-pin" style="left:42%;top:38%"></span>
                    <span class="eco-map-pin" style="left:64%;top:58%"></span>
                    <span class="eco-map-label">Narvik</span>
                </div>
            </div>
            <div class="eco-area-chips">
                @foreach($serviceAreas as $i => $area)
                    <span class="{{ $i === 0 ? 'is-active' : '' }}">{{ $area }}</span>
                @endforeach
            </div>
        </section>

        <section class="eco-section eco-reveal" id="why-us">
            <div class="eco-section-head">
                <div><h2>Почему выбирают BiKuBe 🌿</h2></div>
            </div>
            <div class="eco-why-grid">
                @foreach($whyChooseUs as $item)
                    <div class="eco-why-card eco-tilt">
                        <span class="eco-icon-box eco-icon-sm">@include('public.partials.eco-icon', ['name' => $item['icon']])</span>
                        <strong>{{ $item['title'] }}</strong>
                        <p>{{ $item['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="eco-section eco-reveal" id="faq">
            <div class="eco-section-head">
                <div><h2>Часто задаваемые вопросы</h2><p>Ещё больше ответов — в полном разделе FAQ.</p></div>
            </div>
            <div class="eco-faq-grid">
                @foreach($faqs as $i => $faq)
                    <details class="eco-faq-item">
                        <summary><span>{{ $faq['q'] }}</span><span class="eco-faq-toggle" aria-hidden="true"></span></summary>
                        <p>{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    </main>

    <footer class="eco-footer">
        <div class="eco-footer-grid">
            <div class="eco-footer-brand">
                <span class="eco-brand-mark eco-brand-mark-dark">B</span>
                <strong>BiKuBe</strong>
                <p>Эко-утилизация в Нарвике для дома и бизнеса. Делаем город чище — создаём лучшее завтра.</p>
                <div class="eco-social-row"><span>f</span><span>ig</span><span>tt</span><span>yt</span></div>
            </div>
            <div>
                <h5>Услуги</h5>
                <a href="#what-we-take">Вывоз мебели</a>
                <a href="#what-we-take">Вывоз техники</a>
                <a href="#what-we-take">Смешанный мусор</a>
                <a href="#what-we-take">Садовые отходы</a>
                <a href="/services">Для бизнеса</a>
                <a href="#what-we-take">Передача на добро</a>
            </div>
            <div>
                <h5>Компания</h5>
                <a href="/services">О нас</a>
                <a href="#process">Как это работает</a>
                <a href="#prices">Цены</a>
                <a href="/services">Карьера</a>
                <a href="/services">Контакты</a>
            </div>
            <div>
                <h5>Поддержка</h5>
                <a href="#">FAQ</a>
                <a href="#">Условия использования</a>
                <a href="#">Политика конфиденциальности</a>
                <a href="#">Политика экологии</a>
                <a href="#">Карта сайта</a>
            </div>
            <div>
                <h5>Связаться с нами</h5>
                <a href="tel:+4745002233">📞 +47 45 00 22 33</a>
                <a href="mailto:hei@bikube.no">✉ hei@bikube.no</a>
                <span>📍 Verkstedveien 1, 8514 Narvik, Norway</span>
            </div>
            <div class="eco-footer-hours">
                <strong>Работаем для вас</strong>
                <p>Пн–Пт 07:00 – 21:00<br>Сб 08:00 – 18:00<br>Вс 09:00 – 18:00</p>
                <a class="eco-btn eco-btn-primary" href="/login">Заказать вывоз</a>
            </div>
        </div>
        <div class="eco-footer-copy">
            <span>© {{ date('Y') }} BiKuBe AS. Все права защищены.</span>
            <span>Мы используем 100% зелёную энергию для наших операций.</span>
        </div>
    </footer>
</div>

<style>
.eco-page{--bg:#fdfdf9;--ink:#0c1410;--green:#1f7a4d;--green-deep:#10281c;--lime:#c6f135;--muted:#5b6b63;--line:#e4e7df;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--bg);color:var(--ink);overflow-x:hidden}
.eco-page *{box-sizing:border-box}
.eco-page a{text-decoration:none;color:inherit}
.eco-nav{display:flex;align-items:center;gap:18px;padding:14px 32px;background:var(--green-deep);color:#fff}
.eco-brand{display:flex;align-items:center;gap:10px;color:#fff}
.eco-brand-mark{width:34px;height:34px;border-radius:9px;background:var(--lime);color:#10280f;display:grid;place-items:center;font-weight:900}
.eco-brand strong{display:block;font-size:17px;line-height:1.1}
.eco-brand em{display:block;font-style:normal;font-size:10px;color:#a9c7b3}
.eco-pill{background:rgba(198,241,53,.14);border:1px solid rgba(198,241,53,.4);color:var(--lime);border-radius:999px;padding:5px 12px;font-size:12px;font-weight:700}
.eco-links{display:flex;gap:16px;flex:1;justify-content:center;font-size:13px;font-weight:600;white-space:nowrap}
.eco-locale{font-size:13px;color:#cfe3d6;font-weight:600;margin-right:2px}
.eco-links a:hover{color:var(--lime)}
.eco-actions{display:flex;gap:10px}
.eco-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:9px 16px;border-radius:10px;font-weight:700;font-size:14px;white-space:nowrap;border:1px solid transparent;cursor:pointer}
.eco-btn-primary{background:var(--lime);color:#10280f}
.eco-btn-ghost{border-color:rgba(255,255,255,.25);color:#fff;background:transparent}
.eco-btn-link{background:transparent;color:var(--green-deep);font-weight:700;padding:9px 4px}
.eco-btn-lg{padding:13px 20px;font-size:15px}
section.eco-hero .eco-btn-ghost{border-color:#cfd6cb;color:var(--ink)}
.eco-hero{padding:46px 32px 0;background:linear-gradient(160deg,#eef6ea,#fdfdf9 55%)}
.eco-hero-grid{max-width:1280px;margin:0 auto;display:grid;grid-template-columns:1.05fr .95fr;gap:36px;align-items:center}
.eco-tag{display:inline-block;background:#e7f3e2;color:var(--green);border-radius:999px;padding:5px 12px;font-size:12px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;margin-bottom:14px}
.eco-hero-copy h1{margin:0 0 14px;font-size:clamp(34px,4.4vw,52px);line-height:1.08;font-weight:900}
.eco-hero-copy h1 span{display:block}
.eco-hero-copy p{margin:0 0 22px;color:var(--muted);font-size:17px;line-height:1.5;max-width:520px}
.eco-hero-cta{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.eco-hero-art{position:relative;border-radius:24px;overflow:hidden;min-height:340px;box-shadow:0 30px 60px rgba(16,40,28,.18)}
.eco-slide{position:absolute;inset:-6% -2%;background-size:cover;background-position:center;opacity:0;transition:opacity 1.4s ease;transform:scale(1.08) translateY(0)}
.eco-slide.is-active{opacity:1}
.eco-slide-dots{position:absolute;bottom:16px;left:50%;transform:translateX(-50%);display:flex;gap:7px;z-index:3}
.eco-tilt{transform-style:preserve-3d;transition:transform .2s cubic-bezier(.22,1,.36,1),box-shadow .2s ease;will-change:transform}
.eco-parallax-bg{transition:background-position .05s linear}
.eco-slide-dots button{width:8px;height:8px;padding:0;border-radius:999px;background:rgba(255,255,255,.5);border:0;cursor:pointer;transition:width .25s ease,background .25s ease}
.eco-slide-dots button.is-active{background:#fff;width:22px}
.eco-trust-strip{max-width:1280px;margin:34px auto 0;display:grid;grid-template-columns:repeat(4,1fr);gap:14px;border:1px solid var(--line);border-radius:16px;background:#fff;padding:16px;transform:translateY(28px)}
.eco-trust-strip>div{display:flex;align-items:center;gap:10px}
.eco-trust-icon{width:34px;height:34px;border-radius:9px;background:#eef6ea;display:grid;place-items:center;font-size:16px}
.eco-trust-strip strong{display:block;font-size:13px}
.eco-trust-strip small{color:var(--muted);font-size:11.5px}
.eco-main{max-width:1280px;margin:0 auto;padding:64px 32px 0}
.eco-section{margin-bottom:54px}
.eco-section-head{display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:22px;gap:16px;flex-wrap:wrap}
.eco-section-head h2{margin:0 0 4px;font-size:26px;font-weight:900}
.eco-section-head p{margin:0;color:var(--muted);font-size:14px}
.eco-link{color:var(--green);font-weight:700;font-size:14px}
.eco-icon-box{width:44px;height:44px;border-radius:12px;background:#eef6ea;display:grid;place-items:center;color:var(--green)}
.eco-icon-box svg{width:22px;height:22px;stroke:var(--green);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.eco-icon-sm{width:38px;height:38px}
.eco-take-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px}
.eco-take-card{overflow:hidden;border:1px solid var(--line);border-radius:16px;background:#fff;transition:transform .2s ease,box-shadow .2s ease}
.eco-take-card:hover{transform:translateY(-4px);box-shadow:0 16px 32px rgba(16,40,28,.1)}
.eco-take-img{display:block;aspect-ratio:11/8;background-size:cover;background-position:center}
.eco-take-card h4{margin:14px 16px 4px;font-size:14.5px;font-weight:800}
.eco-take-card p{margin:0 16px 10px;color:var(--muted);font-size:12px;line-height:1.4;min-height:48px}
.eco-take-card a{margin:0 16px 16px;display:inline-block;color:var(--green);font-weight:700;font-size:12.5px}
.eco-process-grid{display:flex;align-items:stretch;gap:10px}
.eco-process-card{flex:1;min-width:0;position:relative;border:1px solid #e9e2cf;border-radius:18px;background:linear-gradient(165deg,#f8f4e8,#f1ebd8);padding:18px 18px 16px;display:flex;flex-direction:column;align-items:flex-start;gap:10px;transition:transform .25s cubic-bezier(.22,1,.36,1),box-shadow .25s ease}
.eco-process-card:hover{transform:translateY(-5px);box-shadow:0 16px 32px rgba(16,40,28,.12)}
.eco-process-icon{position:relative;flex:0 0 auto;width:48px;height:48px;border-radius:14px;background:#fff;display:grid;place-items:center;box-shadow:0 4px 10px rgba(16,40,28,.1)}
.eco-process-icon svg{width:22px;height:22px;stroke:var(--green);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.eco-process-badge{position:absolute;top:-7px;left:-7px;width:20px;height:20px;border-radius:999px;background:var(--green);color:#fff;display:grid;place-items:center;font-size:10.5px;font-weight:900;border:2px solid #f8f4e8}
.eco-process-card strong{display:block;font-size:14px;margin-bottom:1px}
.eco-process-card p{margin:0;color:var(--muted);font-size:12px;line-height:1.4}
.eco-process-arrow{flex:0 0 auto;align-self:center;color:#cdbf94;font-size:20px;font-weight:700}
.eco-price-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:14px}
.eco-price-card{position:relative;border:1px solid var(--line);border-radius:18px;padding:22px 20px;background:#fff;text-align:left;transition:transform .25s cubic-bezier(.22,1,.36,1),box-shadow .25s ease}
.eco-price-card:hover{transform:translateY(-5px);box-shadow:0 18px 36px rgba(16,40,28,.12)}
.eco-price-card.is-popular{border-color:var(--green);box-shadow:0 0 0 3px rgba(31,122,77,.1)}
.eco-price-flag{position:absolute;top:-11px;left:18px;background:var(--green);color:#fff;font-size:11px;font-weight:800;padding:3px 10px;border-radius:999px}
.eco-price-card .eco-icon-box{background:#eef6ea}
.eco-price-card strong{display:block;margin-top:12px;font-size:15px}
.eco-price-card p{margin:2px 0 12px;color:var(--muted);font-size:12.5px}
.eco-price-value{font-size:19px;font-weight:900;color:var(--green-deep)}
.eco-price-card-contact{background:#eef6ea;border-style:dashed}
.eco-contact-row{display:flex;gap:8px;margin-top:8px}
.eco-icon-circle{width:32px;height:32px;border-radius:999px;background:#fff;display:grid;place-items:center;border:1px solid var(--line)}
.eco-price-note{margin:16px 0 0;color:var(--muted);font-size:12.5px;text-align:center}
.eco-impact{position:relative;overflow:hidden;background-image:linear-gradient(120deg,rgba(8,20,14,.92),rgba(8,20,14,.72)),url('https://images.unsplash.com/photo-1758012561437-5e272eb9e1d1?fm=jpg&q=80&w=1600&auto=format&fit=crop');background-size:cover;background-position:center;color:#fff;border-radius:24px;padding:40px;display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:center;margin-bottom:54px}
.eco-impact-copy h2{margin:0 0 10px;font-size:26px;font-weight:900}
.eco-impact-copy p{margin:0;color:#bcd6c6;font-size:14px;line-height:1.5;max-width:420px}
.eco-impact-note{background:rgba(255,255,255,.07);border:1px dashed rgba(198,241,53,.4);border-radius:16px;padding:18px}
.eco-impact-note p{margin:0;color:#d8ecdf;font-size:13.5px;line-height:1.5}
.eco-area-grid{display:grid;grid-template-columns:1fr 1.2fr;gap:24px;align-items:center;margin-bottom:18px}
.eco-area-copy h2{margin:0 0 8px;font-size:24px;font-weight:900}
.eco-area-copy p{margin:0 0 16px;color:var(--muted);font-size:14px}
.eco-area-map{position:relative;height:220px;border-radius:18px;background-size:cover;background-position:center;overflow:hidden;border:1px solid var(--line)}
.eco-map-pin{position:absolute;width:14px;height:14px;border-radius:999px;background:var(--green);box-shadow:0 0 0 6px rgba(31,122,77,.18)}
.eco-map-label{position:absolute;left:50%;top:14px;transform:translateX(-50%);background:#fff;border-radius:8px;padding:4px 10px;font-size:12px;font-weight:800;box-shadow:0 4px 10px rgba(0,0,0,.08)}
.eco-area-chips{display:flex;flex-wrap:wrap;gap:8px}
.eco-area-chips span{border:1px solid var(--line);border-radius:999px;padding:6px 14px;font-size:13px;font-weight:600;color:var(--muted)}
.eco-area-chips span.is-active{background:var(--green-deep);color:#fff;border-color:var(--green-deep)}
.eco-why-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:14px}
.eco-why-card{border:1px solid var(--line);border-radius:16px;padding:20px 18px;background:#fff;transition:transform .25s cubic-bezier(.22,1,.36,1),box-shadow .25s ease,border-color .25s ease}
.eco-why-card:hover{transform:translateY(-5px);box-shadow:0 16px 32px rgba(16,40,28,.12)}
.eco-why-card strong{display:block;margin-top:14px;font-size:14px}
.eco-why-card p{margin:4px 0 0;color:var(--muted);font-size:12px;line-height:1.4}
.eco-why-card:nth-child(1) .eco-icon-box{background:#e7f3e2;color:#1f7a4d}
.eco-why-card:nth-child(1) .eco-icon-box svg{stroke:#1f7a4d}
.eco-why-card:nth-child(2) .eco-icon-box{background:#eaf1fb;color:#2f6fd6}
.eco-why-card:nth-child(2) .eco-icon-box svg{stroke:#2f6fd6}
.eco-why-card:nth-child(3) .eco-icon-box{background:#fdf1e2;color:#c8821f}
.eco-why-card:nth-child(3) .eco-icon-box svg{stroke:#c8821f}
.eco-why-card:nth-child(4) .eco-icon-box{background:#f3ecfb;color:#7a4fc0}
.eco-why-card:nth-child(4) .eco-icon-box svg{stroke:#7a4fc0}
.eco-why-card:nth-child(5) .eco-icon-box{background:#fdeaea;color:#c44343}
.eco-why-card:nth-child(5) .eco-icon-box svg{stroke:#c44343}
.eco-faq-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.eco-faq-item{border:1px solid var(--line);border-radius:14px;padding:4px 18px;background:#fff;transition:border-color .2s ease,box-shadow .2s ease}
.eco-faq-item[open]{border-color:rgba(31,122,77,.4);box-shadow:0 10px 24px rgba(16,40,28,.08)}
.eco-faq-item summary{cursor:pointer;font-weight:700;font-size:14.5px;list-style:none;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 0}
.eco-faq-item summary::-webkit-details-marker{display:none}
.eco-faq-toggle{flex:0 0 auto;width:24px;height:24px;border-radius:999px;background:#eef6ea;color:var(--green);display:grid;place-items:center;font-weight:900;position:relative}
.eco-faq-toggle::before{content:'+';font-size:15px;line-height:1}
.eco-faq-item[open] .eco-faq-toggle::before{content:'–'}
.eco-faq-item p{margin:0 0 16px;color:var(--muted);font-size:13px;line-height:1.55}
.eco-footer{position:relative;background-image:linear-gradient(180deg,rgba(8,20,14,.7),rgba(8,20,14,.88)),url('https://images.unsplash.com/photo-1749324228732-5c35848efc8a?fm=jpg&q=80&w=1600&auto=format&fit=crop');background-size:cover;background-position:center 30%;color:#cfe3d6;margin-top:30px;padding:48px 32px 20px}
.eco-footer-grid{max-width:1280px;margin:0 auto;display:grid;grid-template-columns:1.6fr 1fr 1fr 1fr 1fr;gap:24px}
.eco-footer-brand{display:flex;flex-direction:column;gap:8px}
.eco-brand-mark-dark{width:30px;height:30px;font-size:13px}
.eco-footer-brand p{margin:6px 0 0;font-size:13px;color:#9fc0ab;line-height:1.5}
.eco-social-row{display:flex;gap:8px;margin-top:8px}
.eco-social-row span{width:26px;height:26px;border-radius:999px;border:1px solid rgba(255,255,255,.2);display:grid;place-items:center;font-size:11px}
.eco-footer-grid h5{margin:0 0 10px;color:#fff;font-size:13px}
.eco-footer-grid a,.eco-footer-grid span{display:block;color:#a9c7b3;font-size:13px;margin-bottom:8px}
.eco-footer-grid .eco-btn,.eco-footer-brand .eco-brand-mark{display:inline-flex;color:#10280f;margin-bottom:0}
.eco-footer-hours strong{display:block;color:#fff;margin-bottom:6px;font-size:13px}
.eco-footer-hours p{margin:0 0 12px;color:#9fc0ab;font-size:12.5px;line-height:1.5}
.eco-footer-copy{max-width:1280px;margin:30px auto 0;padding-top:16px;border-top:1px solid rgba(255,255,255,.12);display:flex;justify-content:space-between;color:#8fb29c;font-size:12px;flex-wrap:wrap;gap:8px}
@media(max-width:1100px){.eco-links{display:none}.eco-hero-grid{grid-template-columns:1fr}.eco-hero-art{order:-1;min-height:240px}.eco-trust-strip{grid-template-columns:repeat(2,1fr);transform:none;margin-top:18px}.eco-take-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.eco-price-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.eco-why-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.eco-area-grid{grid-template-columns:1fr}.eco-impact{grid-template-columns:1fr}.eco-footer-grid{grid-template-columns:repeat(2,1fr)}.eco-process-grid{flex-direction:column}.eco-process-arrow{display:none}}
@media(max-width:680px){.eco-links{display:none}.eco-take-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.eco-price-grid{grid-template-columns:1fr}.eco-why-grid{grid-template-columns:1fr}.eco-faq-grid{grid-template-columns:1fr}.eco-footer-grid{grid-template-columns:1fr}}
.eco-reveal{opacity:0;transform:translateY(28px);transition:opacity .7s cubic-bezier(.22,1,.36,1),transform .7s cubic-bezier(.22,1,.36,1)}
.eco-reveal.is-visible{opacity:1;transform:none}
</style>

<script>
(function () {
    var slides = document.querySelectorAll('#eco-hero-slider .eco-slide');
    var dots = document.querySelectorAll('#eco-hero-slider .eco-slide-dots button');
    if (slides.length) {
        var current = 0;
        function goTo(idx) {
            slides[current].classList.remove('is-active');
            dots[current] && dots[current].classList.remove('is-active');
            current = idx;
            slides[current].classList.add('is-active');
            dots[current] && dots[current].classList.add('is-active');
        }
        var timer = setInterval(function () { goTo((current + 1) % slides.length); }, 5000);
        dots.forEach(function (dot, idx) {
            dot.addEventListener('click', function () {
                clearInterval(timer);
                goTo(idx);
                timer = setInterval(function () { goTo((current + 1) % slides.length); }, 5000);
            });
        });
    }
})();

(function () {
    var sections = document.querySelectorAll('.eco-reveal');
    if (!sections.length) return;
    if (!('IntersectionObserver' in window)) {
        sections.forEach(function (s) { s.classList.add('is-visible'); });
        return;
    }
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    sections.forEach(function (s) { observer.observe(s); });
})();
</script>
<script>
(function () {
    var heroArt = document.getElementById('eco-hero-slider');
    var slides = heroArt ? heroArt.querySelectorAll('.eco-slide') : [];
    var parallaxBgs = document.querySelectorAll('.eco-parallax-bg');
    var ticking = false;

    function applyParallax() {
        var vh = window.innerHeight;
        if (heroArt) {
            var hr = heroArt.getBoundingClientRect();
            var shift = hr.top * 0.12;
            slides.forEach(function (s) { s.style.transform = 'scale(1.08) translateY(' + shift + 'px)'; });
        }
        parallaxBgs.forEach(function (el) {
            var r = el.getBoundingClientRect();
            var center = r.top + r.height / 2;
            var offset = ((center - vh / 2) / vh) * 18;
            el.style.backgroundPosition = 'center calc(50% + ' + offset + 'px)';
        });
        ticking = false;
    }
    function onScroll() {
        if (!ticking) { requestAnimationFrame(applyParallax); ticking = true; }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    applyParallax();
})();

(function () {
    var cards = document.querySelectorAll('.eco-tilt');
    if (!cards.length) return;
    var isTouch = matchMedia('(hover: none)').matches;
    if (isTouch) return;
    cards.forEach(function (card) {
        card.addEventListener('mousemove', function (e) {
            var r = card.getBoundingClientRect();
            var px = (e.clientX - r.left) / r.width - 0.5;
            var py = (e.clientY - r.top) / r.height - 0.5;
            card.style.transform = 'perspective(800px) rotateX(' + (-py * 9).toFixed(2) + 'deg) rotateY(' + (px * 11).toFixed(2) + 'deg) translateY(-6px) translateZ(4px)';
        });
        card.addEventListener('mouseleave', function () {
            card.style.transform = '';
        });
    });
})();
</script>
</body>
</html>
