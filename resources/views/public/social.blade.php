<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0" />
    <title>BiKuBe Social Help — социальная помощь рядом</title>
    <meta name="description" content="Социальная помощь BiKuBe: покупки, сопровождение, проверка самочувствия, помощь по дому, доставка лекарств и личные поручения." />
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body>
@php
$careUrl = '/services/social-help/request';
$services = [
    ['title' => 'Покупка продуктов',       'text' => 'Купим и доставим продукты по вашему списку прямо к двери.',                   'img' => asset('images/bikube/delivery/segments/groceries/2.png')],
    ['title' => 'Сопровождение',            'text' => 'На приём, в магазин или на прогулку. Вы не одни.',                            'img' => asset('images/bikube/home/v2/category-social.png')],
    ['title' => 'Проверка самочувствия',    'text' => 'Позвоним, зайдём, напомним о лекарствах и будем на связи.',                  'img' => asset('images/bikube/home/v2/category-assistant.png')],
    ['title' => 'Помощь по дому',           'text' => 'Лёгкая уборка, стирка, смена постельного белья и бытовые дела.',            'img' => asset('images/bikube/home/v2/category-handyman.png')],
    ['title' => 'Доставка лекарств',        'text' => 'Заберём и доставим лекарства из аптеки безопасно и своевременно.',          'img' => asset('images/bikube/delivery/products-real/milk.png')],
    ['title' => 'Личные поручения',         'text' => 'Оплата счетов, отправка посылок и другие мелкие дела за вас.',              'img' => asset('images/bikube/home/v2/category-it.png')],
];
$how = [
    ['title' => 'Свяжитесь с нами',    'text' => 'Оставьте заявку или позвоните. Расскажите, что нужно.'],
    ['title' => 'Согласуем детали',     'text' => 'Координатор уточнит график и подберёт помощника.'],
    ['title' => 'Получите помощь',      'text' => 'Помощник приедет в удобное время.'],
    ['title' => 'Вы довольны',          'text' => 'Проверим результат и остаёмся на связи.'],
];
$safety = [
    ['title' => 'Проверенные помощники',    'text' => 'Отбор, проверка и обучение.'],
    ['title' => 'Прозрачные цены',          'text' => 'Честные тарифы без скрытых платежей.'],
    ['title' => 'Поддержка координатора',   'text' => 'Мы всегда на связи и помогаем оперативно.'],
    ['title' => 'Безопасные платежи',       'text' => 'Шифрование и защита ваших данных.'],
];
$reviews = [
    ['name' => 'Ирина, Narvik',     'text' => 'BiKuBe помогает маме уже несколько месяцев. Мы спокойны, зная, что она под присмотром.'],
    ['name' => 'Олег, Ballangen',   'text' => 'Очень удобно и по-человечески. Всегда на связи и всё делают вовремя.'],
    ['name' => 'Мария, Narvik',     'text' => 'Помощник не только помогает по дому, но и поднимает настроение.'],
];
@endphp

<div class="sh-page" x-data="{
    careUrl: '{{ $careUrl }}',
    name: '',
    phone: '',
    service: 'Выберите услугу',
    details: '',
    goCare() { window.location.href = this.careUrl; }
}">

    <header class="sh-nav">
        <a class="sh-brand" href="/" aria-label="BiKuBe">
            <span>B</span><strong>BiKuBe</strong>
        </a>
        <nav>
            <a href="#services">Tjenester</a>
            <a href="#business">Для компаний</a>
            <a href="#prices">Цены</a>
            <a href="#help">Помощь</a>
        </nav>
        <div>
            <button type="button">Narvik / Ballangen</button>
            @auth
                <a href="/admin">Кабинет</a>
            @else
                <a href="/login">Войти</a>
            @endauth
            <a class="sh-primary" href="{{ $careUrl }}">Зарегистрироваться</a>
        </div>
    </header>

    <section class="sh-hero">
        <div class="sh-wrap sh-hero-grid">
            <div class="sh-copy">
                <p class="sh-pill">С заботой о людях. Для повседневных нужд.</p>
                <h1>Социальная помощь рядом</h1>
                <p>Мы помогаем с повседневными делами: от покупок и доставки лекарств до сопровождения и простого доброго общения. Надёжно, по-человечески и рядом с вами в Narvik / Ballangen.</p>
                <div class="sh-cta">
                    <a class="sh-btn sh-btn-primary" href="#request">Заказать помощь</a>
                    <a class="sh-btn sh-btn-soft" href="#services">Узнать больше</a>
                </div>
                <div class="sh-chips">
                    <span>Местные помощники</span>
                    <span>Гибко и вовремя</span>
                    <span>С заботой и уважением</span>
                </div>
            </div>
            <aside class="sh-proof">
                <h2>Мы рядом, когда это нужно</h2>
                <p>BiKuBe — ваш надёжный партнёр по повседневной поддержке.</p>
                <strong>4,9 <small>из 5</small></strong>
                <span>★★★★★</span>
            </aside>
        </div>
    </section>

    <section id="services" class="sh-wrap sh-services">
        <h2>Чем мы можем помочь</h2>
        <div>
            @foreach($services as $service)
                <article @click="service='{{ $service['title'] }}'">
                    <img src="{{ $service['img'] }}" alt="{{ $service['title'] }}" loading="lazy">
                    <h3>{{ $service['title'] }}</h3>
                    <p>{{ $service['text'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="sh-wrap sh-mid">
        <article class="sh-how">
            <h2>Как это работает</h2>
            <div>
                @foreach($how as $index => $item)
                    <section>
                        <span>{{ $index + 1 }}</span>
                        <h3>{{ $item['title'] }}</h3>
                        <p>{{ $item['text'] }}</p>
                    </section>
                @endforeach
            </div>
        </article>

        <article class="sh-safety">
            @foreach($safety as $item)
                <section>
                    <span></span>
                    <h3>{{ $item['title'] }}</h3>
                    <p>{{ $item['text'] }}</p>
                </section>
            @endforeach
        </article>
    </section>

    <section id="prices" class="sh-wrap sh-request-row">
        <article class="sh-plan">
            <div class="sh-heart">♡</div>
            <div>
                <mark>Рекомендуем</mark>
                <h2>План заботы</h2>
                <p>Регулярная помощь по зафиксированному графику для вашего спокойствия и комфорта.</p>
            </div>
            <ul>
                <li>Регулярные визиты по графику</li>
                <li>Помощник после согласования</li>
                <li>Один координатор для вас</li>
                <li>Гибкие изменения плана</li>
            </ul>
            <strong>от 1 290 kr / мес.</strong>
            <button class="sh-btn sh-btn-primary" type="button" @click="goCare">Выбрать план</button>
        </article>

        <form id="request" class="sh-form" @submit.prevent="goCare">
            <h2>Закажите помощь</h2>
            <p>Заполните короткую форму — мы свяжемся с вами в ближайшее время.</p>
            <div class="sh-form-grid">
                <input x-model="name" placeholder="Ваше имя" required>
                <input x-model="phone" placeholder="Телефон" required>
                <select x-model="service">
                    <option>Выберите услугу</option>
                    @foreach($services as $svc)
                        <option>{{ $svc['title'] }}</option>
                    @endforeach
                </select>
                <input class="wide" x-model="details" placeholder="Опишите, какая помощь вам нужна">
                <button class="sh-btn sh-btn-primary" type="submit">Отправить заявку</button>
            </div>
            <small>Или позвоните нам: +47 12 34 56 78</small>
        </form>
    </section>

    <section class="sh-wrap sh-reviews">
        <h2>Нас рекомендуют семьи</h2>
        <div>
            @foreach($reviews as $review)
                <article>
                    <p>{{ $review['text'] }}</p>
                    <strong>{{ $review['name'] }}</strong>
                    <span>★★★★★</span>
                </article>
            @endforeach
        </div>
    </section>

    <section id="help" class="sh-wrap sh-final-grid">
        <article>
            <h2>Нужна помощь с выбором?</h2>
            <p>Наш координатор подскажет оптимальное решение.</p>
            <a class="sh-btn sh-btn-primary" href="{{ $careUrl }}">Связаться с координатором</a>
        </article>
        <article class="sh-final-map">
            <h2>Мы здесь, рядом</h2>
            <p>Работаем для жителей Narvik / Ballangen каждый день.</p>
        </article>
    </section>

    <footer class="sh-footer">
        <div class="sh-wrap sh-footer-grid">
            <div>
                <a class="sh-brand" href="/"><span>B</span><strong>BiKuBe</strong></a>
                <p>Забота о людях и помощь в повседневных делах в Narvik / Ballangen.</p>
            </div>
            <div>
                <h3>Услуги</h3>
                <a href="#services">Покупка продуктов</a>
                <a href="#services">Сопровождение</a>
                <a href="#services">Доставка лекарств</a>
            </div>
            <div>
                <h3>Поддержка</h3>
                <a href="#request">Как это работает</a>
                <a href="#help">Связаться с нами</a>
            </div>
            <div>
                <h3>Контакты</h3>
                <span>post@bikube.no</span>
                <span>Narvik / Ballangen, Norge</span>
            </div>
        </div>
    </footer>

</div>

<style>
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;padding:0;max-width:100%;overflow-x:hidden}
.sh-page{--bg:#031121;--panel:#071d33;--panel2:#0a2740;--line:#23506e;--text:#f8fbff;--muted:#a9bfd4;--mint:#7cf0df;background:linear-gradient(180deg,#031121,#04182b 52%,#031121);color:var(--text);font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;overflow-x:hidden;-webkit-font-smoothing:antialiased}
.sh-wrap{max-width:1380px;margin:0 auto;padding:0 32px}
.sh-nav{position:sticky;top:0;z-index:40;min-height:66px;display:flex;align-items:center;gap:30px;padding:0 54px;background:rgba(3,14,28,.84);border-bottom:1px solid rgba(123,164,197,.18);backdrop-filter:blur(18px)}
.sh-brand{display:flex;align-items:center;gap:10px;color:#fff;text-decoration:none}
.sh-brand span{width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#7cf0df,#26a0ba);display:grid;place-items:center;color:#061b22;font-weight:950;font-size:18px}
.sh-brand strong{font-size:27px}
.sh-nav nav{display:flex;gap:30px;margin-left:auto}
.sh-nav a,.sh-nav button{color:#eaf6ff;text-decoration:none;font-size:14px;font-weight:850}
.sh-nav>div{display:flex;gap:12px;align-items:center}
.sh-nav button,.sh-nav>div a{border:1px solid rgba(154,190,220,.36);background:rgba(7,23,41,.68);border-radius:8px;padding:11px 17px;cursor:pointer}
.sh-nav .sh-primary{background:var(--mint);color:#061b22;border-color:transparent}
.sh-hero{min-height:560px;background-image:linear-gradient(90deg,#031121 0%,rgba(3,17,33,.88) 40%,rgba(3,17,33,.22)),linear-gradient(180deg,transparent 74%,#031121),url('{{ asset("images/bikube/home/v2/category-social.png") }}');background-size:cover;background-position:center right;display:flex;align-items:center}
.sh-hero-grid{display:grid;grid-template-columns:1fr 360px;align-items:center;gap:48px;width:100%}
.sh-copy{max-width:650px}
.sh-pill{display:inline-flex;gap:8px;border:1px solid rgba(124,240,223,.4);border-radius:999px;color:#c7fffa;background:rgba(124,240,223,.08);padding:7px 14px;font-size:13px}
.sh-copy h1{font-size:clamp(50px,5.8vw,86px);line-height:.98;margin:22px 0 18px}
.sh-copy p:not(.sh-pill){color:#d0deeb;font-size:18px;line-height:1.55}
.sh-cta,.sh-chips{display:flex;gap:14px;flex-wrap:wrap;margin-top:24px}
.sh-btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 24px;border-radius:8px;border:1px solid transparent;text-decoration:none;font-weight:950;cursor:pointer;font-size:15px}
.sh-btn-primary{background:var(--mint);color:#061b22;box-shadow:0 0 30px rgba(124,240,223,.18)}
.sh-btn-soft{background:rgba(7,23,41,.72);border-color:rgba(154,190,220,.38);color:#fff}
.sh-chips span{border:1px solid rgba(124,240,223,.32);background:rgba(7,23,41,.76);border-radius:10px;padding:10px 14px;color:#dffdfa;font-weight:850}
.sh-proof{border:1px solid rgba(124,240,223,.32);background:rgba(7,23,41,.78);border-radius:16px;padding:24px;box-shadow:0 24px 70px rgba(0,0,0,.25)}
.sh-proof h2{margin:0 0 10px}
.sh-proof p{color:var(--muted)}
.sh-proof strong{display:block;font-size:25px}
.sh-proof span,.sh-reviews span{color:#ffd95a}
.sh-services{margin-top:18px}
.sh-services h2{text-align:center;font-size:30px;margin:0 0 16px}
.sh-services>div{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px}
.sh-services article{border:1px solid rgba(123,164,197,.34);background:linear-gradient(180deg,rgba(11,31,52,.94),rgba(6,20,36,.98));border-radius:12px;padding:14px;cursor:pointer;transition:transform .22s,border-color .22s}
.sh-services article:hover{transform:translateY(-5px);border-color:var(--mint)}
.sh-services img{width:100%;aspect-ratio:1.3;object-fit:cover;border-radius:10px;margin-bottom:12px}
.sh-services h3{margin:0 0 8px;font-size:17px}
.sh-services p{margin:0;color:#bdd1e5;font-size:13px;line-height:1.4}
.sh-mid{display:grid;grid-template-columns:1.1fr .9fr;gap:16px;margin-top:18px}
.sh-how,.sh-safety,.sh-plan,.sh-form,.sh-reviews,.sh-final-grid article{border:1px solid rgba(123,164,197,.28);background:rgba(7,23,41,.75);border-radius:16px;padding:22px}
.sh-how h2,.sh-form h2,.sh-plan h2,.sh-reviews h2{font-size:29px;margin:0 0 18px}
.sh-how>div{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.sh-how section{text-align:center}
.sh-how span{width:58px;height:58px;border:1px solid rgba(124,240,223,.4);border-radius:999px;margin:0 auto 12px;display:grid;place-items:center;color:var(--mint);font-weight:950;font-size:20px}
.sh-how h3{font-size:15px;margin:0 0 8px}
.sh-how p,.sh-safety p,.sh-plan p,.sh-form p,.sh-final-grid p,.sh-footer p{color:var(--muted);line-height:1.45}
.sh-safety{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.sh-safety section{text-align:center}
.sh-safety span{width:54px;height:54px;border-radius:999px;border:1px solid rgba(124,240,223,.38);display:block;margin:0 auto 12px}
.sh-safety span::after{content:'✓';display:grid;place-items:center;height:100%;color:var(--mint);font-weight:950}
.sh-safety h3{font-size:16px;margin:0 0 8px}
.sh-request-row{display:grid;grid-template-columns:1fr 1.05fr;gap:16px;margin-top:18px}
.sh-plan{display:grid;grid-template-columns:90px 1fr 1.1fr auto;gap:18px;align-items:center;border-color:rgba(124,240,223,.55);box-shadow:0 0 40px rgba(124,240,223,.07)}
.sh-heart{width:78px;height:78px;border-radius:999px;border:1px solid rgba(124,240,223,.42);display:grid;place-items:center;color:var(--mint);font-size:44px}
.sh-plan mark{background:rgba(124,240,223,.2);color:#dffdfa;border-radius:999px;padding:4px 9px;font-size:11px}
.sh-plan h2{margin:6px 0 8px;font-size:22px}
.sh-plan ul{list-style:none;margin:0;padding:0;display:grid;gap:7px;color:#dde9f5}
.sh-plan li::before{content:'✓';color:var(--mint);margin-right:8px}
.sh-plan strong{font-size:20px;white-space:nowrap}
.sh-form-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px}
.sh-form input,.sh-form select{height:44px;border-radius:8px;border:1px solid rgba(154,190,220,.34);background:#061527;color:#fff;padding:0 12px;font-size:14px}
.sh-form input::placeholder{color:#7a8fa0}
.sh-form select option{background:#061527}
.sh-form .wide{grid-column:1/3}
.sh-form small{display:block;margin-top:10px;color:var(--muted)}
.sh-reviews{margin-top:18px}
.sh-reviews h2{text-align:center;margin-bottom:18px}
.sh-reviews>div{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.sh-reviews article{border:1px solid rgba(123,164,197,.24);border-radius:12px;padding:16px;background:rgba(255,255,255,.025)}
.sh-reviews p{color:#dce9f4;margin:0 0 12px}
.sh-reviews strong{display:block;margin-bottom:4px;font-size:14px}
.sh-final-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:18px}
.sh-final-map{background-image:linear-gradient(90deg,rgba(7,23,41,.92),rgba(7,23,41,.55)),url('{{ asset("images/bikube/home/v2/category-social.png") }}');background-size:cover;background-position:center}
.sh-footer{border-top:1px solid rgba(123,164,197,.22);margin-top:22px;padding:30px 0}
.sh-footer-grid{display:grid;grid-template-columns:1.3fr 1fr 1fr 1fr;gap:24px}
.sh-footer h3{margin:0 0 14px;color:#e2eef8}
.sh-footer a,.sh-footer span{display:block;color:#c8d8e8;text-decoration:none;margin-bottom:8px;font-size:14px}
.sh-footer a:hover{color:var(--mint)}
@media(max-width:1120px){
    .sh-nav nav{display:none}
    .sh-hero-grid,.sh-mid,.sh-request-row,.sh-final-grid{grid-template-columns:1fr}
    .sh-services>div{grid-template-columns:repeat(3,minmax(0,1fr))}
    .sh-safety,.sh-how>div{grid-template-columns:repeat(2,minmax(0,1fr))}
    .sh-plan{grid-template-columns:1fr 1fr}
    .sh-footer-grid{grid-template-columns:1fr 1fr}
    .sh-form .wide{grid-column:1/-1}
}
@media(max-width:720px){
    .sh-nav{position:relative;padding:14px 18px;flex-wrap:wrap}
    .sh-nav>div{width:100%;justify-content:space-between}
    .sh-nav button{display:none}
    .sh-wrap{padding-inline:16px}
    .sh-hero{padding:40px 0;background-position:center}
    .sh-services>div,.sh-safety,.sh-how>div,.sh-plan,.sh-form-grid,.sh-reviews>div,.sh-footer-grid{grid-template-columns:1fr}
    .sh-copy h1{font-size:44px}
    .sh-proof{max-width:420px}
    .sh-form button{width:100%}
}
</style>
</body>
</html>
