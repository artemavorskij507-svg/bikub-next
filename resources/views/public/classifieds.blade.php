<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0" />
    <title>BiKuBe Market - Умная доска объявлений</title>
    <meta name="description" content="Покупайте, продавайте и заказывайте доставку по всей Норвегии с BiKuBe Market." />
<style>
.mk-page{--bg:#050c1a;--card:#0c182d;--line:#23344f;--muted:#9fb2cc;--txt:#f4f7fc;--accent:#d9ff2f;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:radial-gradient(circle at 78% 3%,rgba(161,255,48,.12),transparent 22%),radial-gradient(circle at 5% 32%,rgba(31,112,214,.16),transparent 24%),linear-gradient(180deg,#030812 0%,#06101e 44%,#020813 100%);color:var(--txt);overflow-x:hidden}
.mk-page *{box-sizing:border-box}
.mk-wrap{max-width:1420px;margin:0 auto;padding:0 20px}
.mk-header{padding-top:0}
.mk-topbar{min-height:78px;position:relative;z-index:5;display:flex;align-items:center;gap:24px}
.mk-logo{display:flex;align-items:center;gap:10px;color:#eaf2ff;text-decoration:none}
.mk-logo-badge{width:42px;height:42px;border:2px solid var(--accent);border-radius:8px;display:grid;place-items:center;font-weight:800;color:var(--accent);box-shadow:0 0 24px rgba(217,255,47,.26);position:relative}
.mk-logo-badge::before{content:'';position:absolute;inset:7px;border:1px solid currentColor;border-radius:5px;transform:rotate(30deg)}
.mk-logo strong{display:block;font-size:24px;line-height:1}
.mk-logo em{display:block;font-style:normal;color:var(--accent);font-size:21px;font-weight:900;line-height:1.1}
.mk-nav{display:flex;gap:20px;flex:1;min-width:0;justify-content:center}
.mk-nav a{color:#f0f6ff;text-decoration:none;font-weight:600;font-size:13px}
.mk-nav a:hover{color:var(--accent)}
.mk-top-icons{display:flex;gap:8px}
.mk-top-icons span{display:grid;place-items:center;width:36px;height:36px;background:transparent;color:#f5fbff;font-size:24px;cursor:pointer}
.mk-actions{display:flex;gap:10px}
.mk-btn{display:inline-flex;align-items:center;justify-content:center;padding:10px 16px;border-radius:12px;border:1px solid transparent;text-decoration:none;font-weight:700;white-space:nowrap;cursor:pointer}
.mk-btn-ghost{border-color:var(--line);color:#dbe8f8;background:rgba(9,21,39,.65)}
.mk-btn-primary{background:var(--accent);color:#152507;box-shadow:0 0 0 1px rgba(255,255,255,.12) inset,0 0 28px rgba(217,255,47,.26)}
.mk-btn-search{min-height:58px;height:58px;border-radius:14px;font-size:15px}
.mk-hero{position:relative;max-width:none;width:100%;margin-top:-78px;min-height:430px;padding-top:92px;background-image:linear-gradient(90deg,rgba(2,7,15,.9) 0%,rgba(3,9,18,.72) 35%,rgba(3,9,18,.2) 72%,rgba(3,9,18,.62) 100%),linear-gradient(180deg,rgba(2,8,17,0) 72%,#06101e 100%),url('{{ asset('images/bikube/classifieds/doska.jpg') }}');background-size:cover;background-position:center top;display:grid;grid-template-columns:1fr}
.mk-hero-copy{padding:64px max(20px,calc((100vw - 1420px)/2 + 20px)) 64px;max-width:820px;position:relative;z-index:2}
.mk-hero h1{font-size:clamp(46px,5.2vw,86px);line-height:1.03;margin:0 0 16px;font-weight:900;max-width:620px;letter-spacing:0;text-shadow:0 12px 38px rgba(0,0,0,.55)}
.mk-hero p{margin:0;color:#f1f6ff;max-width:520px;font-size:21px;line-height:1.35;font-weight:700;text-shadow:0 8px 24px rgba(0,0,0,.55)}
.mk-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:0;margin-top:24px;max-width:760px;border:1px solid rgba(217,255,47,.28);border-radius:14px;background:rgba(4,10,20,.92);box-shadow:0 18px 50px rgba(0,0,0,.45);overflow:hidden}
.mk-kpis article{border:0;border-right:1px solid rgba(217,255,47,.16);background:transparent;padding:16px 18px;display:grid;grid-template-columns:30px 1fr;column-gap:10px;align-items:start;min-width:0}
.mk-kpis article::before{content:'◇';color:var(--accent);font-size:24px;line-height:1.1;grid-column:1;grid-row:1 / span 2}
.mk-kpis article:last-child{border-right:0}
.mk-kpis strong{grid-column:2;color:#fff;font-size:16px;line-height:1.3;display:block;word-break:normal}
.mk-kpis span{grid-column:2;color:#aebfd8;font-weight:600;font-size:13px;line-height:1.35;display:block;margin-top:3px}
.mk-search{margin-top:-44px;position:relative;z-index:4}
.mk-search-form{display:grid;grid-template-columns:2fr 1fr 1fr 180px;gap:0;border:1px solid rgba(137,166,208,.42);background:rgba(3,12,22,.86);padding:10px;border-radius:22px;box-shadow:0 18px 70px rgba(0,0,0,.42),0 0 0 8px rgba(15,30,53,.28);backdrop-filter:blur(18px)}
.mk-input{padding:4px 18px;border-right:1px solid rgba(148,168,198,.24)}
.mk-input-static{border-right:0}
.mk-input span{display:none}
.mk-input input,.mk-input select{width:100%;height:58px;border:0;background:transparent;color:#eef5ff;padding:0;font-weight:700;font-size:15px;font-family:inherit}
.mk-input select option{background:#081427}
.mk-chips{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0 0 12px;align-items:center}
.mk-chips::before{content:'Популярно сейчас:';color:#d2ddec;font-size:13px;margin-right:6px}
.mk-chips span{background:rgba(217,255,47,.07);border:1px solid rgba(217,255,47,.22);padding:5px 10px;border-radius:999px;color:#dbe8fb;font-size:12px;cursor:pointer;transition:background .2s ease,border-color .2s ease}
.mk-chips span:hover{background:rgba(217,255,47,.16);border-color:rgba(217,255,47,.4)}
.mk-main{padding:22px 20px 38px;max-width:1420px;margin:0 auto}
.mk-section{margin-bottom:24px}
.mk-category-section .mk-row-head{display:none}
.mk-categories-grid{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:12px}
.mk-category-card{display:block;border:1px solid rgba(150,172,206,.34);border-radius:14px;background:linear-gradient(180deg,rgba(15,30,50,.86),rgba(7,17,30,.96));padding:10px;color:#eef5ff;text-decoration:none;transition:transform .22s ease,border-color .22s ease,box-shadow .22s ease;box-shadow:inset 0 1px 0 rgba(255,255,255,.06);min-height:170px}
.mk-category-card:hover{transform:translateY(-4px);border-color:rgba(217,255,47,.72);box-shadow:0 18px 42px rgba(0,0,0,.32)}
.mk-category-image{display:block;width:100%;aspect-ratio:1.25;border-radius:10px;background-size:cover;background-position:center;background-color:#071526;filter:saturate(1.1) contrast(1.05)}
.mk-category-name{display:block;text-align:center;font-weight:800;font-size:17px;margin-top:8px}
.mk-category-count{display:block;color:#90a7c7;font-size:13px;text-align:center}
.mk-row-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
.mk-row-head h2{margin:0;font-size:30px;font-weight:900;display:flex;align-items:center;gap:10px}
.mk-row-head h2 span{color:var(--accent)}
.mk-row-head a{color:#d8ec97;text-decoration:none;font-weight:700}
.mk-featured-section{margin-top:38px}
.mk-empty{border:1px dashed rgba(217,255,47,.4);border-radius:18px;background:linear-gradient(155deg,rgba(217,255,47,.1),rgba(7,16,29,.7));padding:34px 30px;display:flex;align-items:center;gap:20px}
.mk-empty-icon{flex:0 0 auto;width:56px;height:56px;border-radius:14px;display:grid;place-items:center;background:rgba(217,255,47,.14);border:1px solid rgba(217,255,47,.4)}
.mk-empty-icon svg{width:28px;height:28px;stroke:#d9ff2f;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.mk-empty h3{margin:0 0 6px;font-size:20px;font-weight:900}
.mk-empty p{margin:0;color:#a8bdd7;font-size:14px;line-height:1.45;max-width:640px}
@media(max-width:560px){.mk-empty{flex-direction:column;text-align:center}}
.mk-ads-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}
.mk-ad-card{border:1px solid rgba(231,255,78,.28);border-radius:12px;background:linear-gradient(180deg,rgba(14,27,45,.92),rgba(7,16,29,.98));overflow:hidden;position:relative;transition:transform .22s ease,border-color .22s ease,box-shadow .22s ease;box-shadow:inset 0 1px 0 rgba(255,255,255,.05)}
.mk-ad-card:hover{transform:translateY(-5px);border-color:rgba(217,255,47,.65);box-shadow:0 22px 54px rgba(0,0,0,.38)}
.mk-ad-image-wrap{position:relative;aspect-ratio:16/11;background:#12243f}
.mk-ad-image{width:100%;height:100%;object-fit:cover;display:block;filter:saturate(1.08) contrast(1.08)}
.mk-ad-badges{position:absolute;left:10px;top:10px;display:flex;gap:6px;flex-wrap:wrap}
.mk-badge{font-size:10px;font-weight:800;padding:4px 7px;border-radius:999px}
.mk-badge-gold{background:#e7f366;color:#263400}
.mk-badge-red{background:#ff5b76;color:#fff}
.mk-badge-blue{background:#3a8dff;color:#fff}
.mk-ad-content{background:linear-gradient(180deg,rgba(8,17,30,.15),rgba(7,14,25,.94));padding:14px 16px 12px}
.mk-ad-title{margin:0 0 5px;font-size:17px;line-height:1.2;font-weight:800}
.mk-ad-price{margin:0;color:#d9ff2f;font-size:17px;font-weight:900}
.mk-ad-meta{display:flex;justify-content:flex-start;gap:10px;margin-top:7px;color:#9db3ce;font-size:12px}
.mk-ad-trust{margin-top:9px;color:#dfffa1;border-top:1px solid rgba(255,255,255,.08);padding:10px 0 0;font-size:12px}
.mk-ad-trust::before{content:'◈ ';color:var(--accent)}
.mk-ad-link{display:block;color:inherit;text-decoration:none}
.mk-delivery-banner{margin-top:28px;min-height:240px;display:grid;grid-template-columns:.9fr 1.1fr;gap:14px;border:1px solid rgba(217,255,47,.44);border-radius:18px;background-image:linear-gradient(90deg,rgba(5,13,24,.9),rgba(5,13,24,.45)),url('{{ asset('images/bikube/classifieds/doska.jpg') }}');background-size:cover;background-position:center 42%;overflow:hidden}
.mk-delivery-banner>div:first-child{padding:18px 0 18px 20px}
.mk-delivery-banner h3{margin:0 0 8px;font-size:36px;font-weight:900}
.mk-delivery-banner p{margin:0 0 10px;color:#c6d6ec}
.mk-delivery-banner ul{display:flex;gap:14px;list-style:none;padding:0;margin:0;color:#dbefb6;font-weight:700;flex-wrap:wrap}
.mk-banner-art{background-image:linear-gradient(90deg,rgba(7,17,33,.18),rgba(7,17,33,0)),url('{{ asset('images/bikube/home/v2/category-delivery.jpg') }}');background-size:contain;background-repeat:no-repeat;background-position:center right}
.mk-trust-section{border:1px solid #21344e;border-radius:22px;background:radial-gradient(circle at 14% 18%,rgba(63,141,255,.14),transparent 42%),radial-gradient(circle at 86% 82%,rgba(217,255,47,.12),transparent 42%),rgba(5,11,21,.7);backdrop-filter:blur(10px);padding:22px;margin-top:18px}
.mk-trust-section h3{margin:0 0 18px;text-align:center;font-size:24px;font-weight:900;letter-spacing:.01em}
.mk-trust-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.mk-posting-steps{border:1px solid #21354f;border-radius:22px;background:radial-gradient(circle at 18% 22%,rgba(217,255,47,.12),transparent 42%),radial-gradient(circle at 82% 78%,rgba(63,141,255,.13),transparent 42%),rgba(5,11,21,.7);backdrop-filter:blur(10px);padding:22px;margin-top:16px}
.mk-posting-steps h3{margin:0 0 18px;text-align:center;font-size:24px;font-weight:900}
.mk-posting-steps-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
.mk-tile{position:relative;overflow:hidden;border-radius:20px;height:340px;box-shadow:0 30px 80px rgba(0,0,0,.45);cursor:default;transition:transform .5s cubic-bezier(.22,1,.36,1)}
.mk-tile:hover{transform:translateY(-8px)}
.mk-tile-bg{position:absolute;inset:0;background-size:cover;background-position:center;transform:scale(1.08);transition:transform .6s cubic-bezier(.22,1,.36,1)}
.mk-tile:hover .mk-tile-bg{transform:scale(1.12)}
.mk-tile-overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(3,8,20,.85) 0%,rgba(3,8,20,.55) 32%,rgba(3,8,20,.1) 60%,rgba(3,8,20,.45) 100%),linear-gradient(to right,rgba(3,8,20,.55),rgba(3,8,20,.15));transition:opacity .5s ease}
.mk-tile:hover .mk-tile-overlay{opacity:.86}
.mk-tile-badge{position:absolute;top:24px;left:28px;z-index:2;display:grid;place-items:center;width:30px;height:30px;border-radius:999px;border:2px solid #6e8918;background:#d9ff2f;color:#152507;font-weight:900;font-size:14px;box-shadow:0 6px 16px rgba(0,0,0,.5)}
.mk-tile-content{position:absolute;left:28px;right:24px;top:26px;z-index:2}
.mk-tile-badge ~ .mk-tile-content{top:66px}
.mk-tile-content h4{margin:0 0 8px;font-size:24px;font-weight:800;color:#fff;letter-spacing:-.01em;text-shadow:0 6px 20px rgba(0,0,0,.5)}
.mk-tile-content p{margin:0;color:#fff;opacity:.82;font-size:15px;line-height:1.45;text-shadow:0 4px 16px rgba(0,0,0,.5)}
.mk-trust-grid .mk-tile:nth-child(1){border:1px solid rgba(58,141,255,.35)}
.mk-trust-grid .mk-tile:nth-child(2){border:1px solid rgba(217,255,47,.3)}
.mk-trust-grid .mk-tile:nth-child(3){border:1px solid rgba(255,177,61,.32)}
.mk-trust-grid .mk-tile:nth-child(4){border:1px solid rgba(191,138,255,.32)}
.mk-step-card{position:relative;display:flex;align-items:center;gap:14px;border:1px solid #304665;border-radius:14px;padding:13px 16px;min-height:78px;background:rgba(10,22,41,.84);transition:transform .22s ease,border-color .22s ease,box-shadow .22s ease}
.mk-step-card:hover{transform:translateY(-3px);border-color:rgba(217,255,47,.5);box-shadow:0 12px 28px rgba(0,0,0,.35)}
.mk-step-card:not(:last-child)::after{content:'···';position:absolute;right:-19px;top:50%;transform:translateY(-50%);color:#d8d28d;letter-spacing:2px;font-weight:700}
.mk-step-badge{flex:0 0 auto;display:grid;place-items:center;width:24px;height:24px;border-radius:999px;border:2px solid #6e8918;background:#d9ff2f;color:#152507;font-weight:900;font-size:12px}
.mk-step-thumb{flex:0 0 auto;width:52px;height:52px;border-radius:10px;background-size:cover;background-position:center;border:1px solid rgba(255,255,255,.12);box-shadow:0 4px 10px rgba(0,0,0,.35)}
.mk-step-body{flex:1 1 auto;min-width:0;display:flex;flex-direction:column;justify-content:center}
.mk-step-body h4{margin:0 0 3px;font-size:13.5px;font-weight:800;color:#fff;line-height:1.25}
.mk-step-body p{margin:0;color:#9fb2cc;font-size:11px;line-height:1.35}
.mk-footer{border:1px solid #1d3049;border-radius:16px;margin:18px auto 0;padding:18px 0 18px;background-image:linear-gradient(rgba(5,12,22,.82),rgba(5,12,22,.88)),url('{{ asset('images/bikube/classifieds/footer-bg.jpg') }}');background-size:cover;background-position:center;backdrop-filter:blur(10px);max-width:1420px;overflow:hidden}
.mk-footer-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:18px}
.mk-footer h4,.mk-footer h5{margin:0 0 8px;color:#fff}
.mk-footer p{margin:0;color:#a2b6d0;font-size:18px;line-height:1.35}
.mk-footer a{display:block;color:#cde0f9;text-decoration:none;margin-bottom:6px}
.mk-footer-brand h4{font-size:30px;margin-bottom:6px}
.mk-social-row{display:flex;gap:8px;margin-top:12px}
.mk-social-row span{display:grid;place-items:center;min-width:26px;height:26px;border-radius:999px;border:1px solid #334c6e;color:#d7e7fb;font-size:11px}
.mk-store-row{display:flex;gap:8px;flex-wrap:wrap}
.mk-store-row span{border:1px solid #324966;border-radius:8px;padding:8px 11px;font-size:13px;color:#cde0f9}
.mk-copy{margin-top:14px;padding-top:14px;border-top:1px solid #1c2b43;color:#9bb2cf;font-size:13px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
@media(max-width:1180px){.mk-nav{display:none}.mk-top-icons{display:none}.mk-hero{margin-top:0;padding-top:0;min-height:480px;background-position:58% top}.mk-search{margin-top:14px}.mk-search-form{grid-template-columns:1fr 1fr}.mk-input{border-right:0}.mk-categories-grid{grid-template-columns:repeat(4,minmax(0,1fr))}.mk-ads-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.mk-trust-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.mk-posting-steps-grid{grid-template-columns:1fr}.mk-step-card::after{content:none}.mk-delivery-banner{grid-template-columns:1fr}.mk-footer-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:760px){.mk-topbar{flex-wrap:wrap}.mk-actions{width:100%;display:grid;grid-template-columns:1fr 1fr}.mk-hero-copy{padding:34px 20px}.mk-hero{min-height:500px;background-position:64% top}.mk-kpis{grid-template-columns:1fr}.mk-kpis article{border-right:0;border-bottom:1px solid rgba(217,255,47,.16)}.mk-kpis article:last-child{border-bottom:0}.mk-search-form,.mk-categories-grid,.mk-ads-grid,.mk-trust-grid{grid-template-columns:1fr}.mk-footer-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
@php
$marketKpis = [
    ['value' => 'Пилотный запуск',          'label' => 'Narvik и Ballangen'],
    ['value' => 'Пока нет объявлений',      'label' => 'станьте первым'],
    ['value' => 'Доставка через BiKuBe',    'label' => 'после подтверждения сделки'],
];
$heroChips = ['iPhone','Квартира в Осло','Доставка из Narvik','Работа в IT','Sykkel'];
$categoryTiles = [
    ['name'=>'Недвижимость','count'=>0,'image'=>asset('images/bikube/home/v2/category-moving.jpg'),'href'=>'/classifieds?category=real-estate'],
    ['name'=>'Авто',        'count'=>0,'image'=>asset('images/bikube/home/v2/category-tow.jpg'),   'href'=>'/classifieds?category=auto'],
    ['name'=>'Электроника', 'count'=>0,'image'=>asset('images/bikube/home/v2/category-it.jpg'),    'href'=>'/classifieds?category=electronics'],
    ['name'=>'Работа',      'count'=>0,'image'=>asset('images/bikube/home/v2/category-it.jpg'),    'href'=>'/classifieds?category=jobs'],
    ['name'=>'Услуги',      'count'=>0,'image'=>asset('images/bikube/home/v2/category-handyman.jpg'),'href'=>'/classifieds?category=services'],
    ['name'=>'Мебель',      'count'=>0,'image'=>asset('images/bikube/home/v2/category-classifieds.jpg'),'href'=>'/classifieds?category=furniture'],
    ['name'=>'Одежда',      'count'=>0,'image'=>asset('images/bikube/home/v2/category-social.jpg'),'href'=>'/classifieds?category=clothes'],
    ['name'=>'Всё',         'count'=>0,'image'=>asset('images/bikube/home/v2/category-classifieds.jpg'),'href'=>'/classifieds'],
];
$postingSteps = [
    ['step'=>'1','title'=>'Создайте объявление','text'=>'Добавьте фото и короткое описание товара.','image'=>asset('images/bikube/classifieds/step-create.jpg')],
    ['step'=>'2','title'=>'Заполните детали','text'=>'Цена, категория и местоположение в Норвегии.','image'=>asset('images/bikube/classifieds/step-details.jpg')],
    ['step'=>'3','title'=>'Опубликуйте','text'=>'Получайте отклики и договоритесь о доставке.','image'=>asset('images/bikube/classifieds/step-publish.jpg')],
];
$trustCards = [
    ['title'=>'Проверенные пользователи','text'=>'Мы проверяем аккаунты, чтобы площадка была безопаснее.','image'=>asset('images/bikube/classifieds/trust-shield.jpg'),'color'=>'rgba(58,141,255,.4)'],
    ['title'=>'Безопасный чат','text'=>'Общайтесь и уточняйте детали сделки без риска.','image'=>asset('images/bikube/classifieds/trust-chat.jpg'),'color'=>'rgba(217,255,47,.35)'],
    ['title'=>'Рейтинг и отзывы','text'=>'Реальные отзывы помогают выбрать лучшее.','image'=>asset('images/bikube/classifieds/trust-rating.jpg'),'color'=>'rgba(255,177,61,.38)'],
    ['title'=>'Безопасные сделки','text'=>'Следуйте нашим советам и совершайте сделки без рисков.','image'=>asset('images/bikube/classifieds/trust-safe.jpg'),'color'=>'rgba(191,138,255,.38)'],
];
@endphp

<div class="mk-page">
    <header class="mk-header">
        <div class="mk-topbar mk-wrap">
            <a href="/" class="mk-logo" aria-label="BiKuBe">
                <span class="mk-logo-badge">B</span>
                <span><strong>BiKuBe</strong><em>Market</em></span>
            </a>
            <nav class="mk-nav">
                <a href="/classifieds">Объявления</a>
                <a href="/services">Категории</a>
                <a href="/services/delivery">Доставка</a>
                <a href="/become-worker">Для бизнеса</a>
            </nav>
            <div class="mk-top-icons">
                <span aria-label="Избранное">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-6.7-4.2-9.3-8.2C.4 9.2 2.3 5 6.2 5c2 0 3.4 1.1 4.2 2.2C11.2 6.1 12.6 5 14.6 5c3.9 0 5.8 4.2 3.5 7.8C15.5 16.8 12 21 12 21Z"/></svg>
                </span>
                <span aria-label="Уведомления">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 10.5V9a6 6 0 0 0-12 0v1.5c0 2.2-.7 3.6-1.5 4.7-.4.6 0 1.3.7 1.3h13.6c.7 0 1.1-.8.7-1.3-.8-1.1-1.5-2.5-1.5-4.7Z"/><path d="M9.6 19a2.5 2.5 0 0 0 4.8 0"/></svg>
                </span>
            </div>
            <div class="mk-actions">
                @auth
                    <a class="mk-btn mk-btn-ghost" href="/admin">Кабинет</a>
                    <a class="mk-btn mk-btn-primary" href="/login">+ Разместить объявление</a>
                @else
                    <a class="mk-btn mk-btn-ghost" href="/login">Войти</a>
                    <a class="mk-btn mk-btn-primary" href="/login">+ Разместить объявление</a>
                @endauth
            </div>
        </div>

        <section class="mk-hero" aria-label="BiKuBe Market">
            <div class="mk-hero-copy">
                <h1>Умная доска объявлений</h1>
                <p>Покупайте, продавайте и заказывайте доставку по всей Норвегии легко и безопасно.</p>
                <div class="mk-kpis">
                    @foreach($marketKpis as $kpi)
                        <article>
                            <strong>{{ $kpi['value'] }}</strong>
                            <span>{{ $kpi['label'] }}</span>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="mk-search mk-wrap">
            <form method="GET" action="/classifieds" class="mk-search-form">
                <label class="mk-input">
                    <span>Поиск</span>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Что вы ищете?">
                </label>
                <label class="mk-input">
                    <span>Категория</span>
                    <select name="category">
                        <option value="">Все категории</option>
                        <option value="real-estate">Недвижимость</option>
                        <option value="auto">Авто</option>
                        <option value="electronics">Электроника</option>
                        <option value="jobs">Работа</option>
                        <option value="services">Услуги</option>
                        <option value="furniture">Мебель</option>
                    </select>
                </label>
                <label class="mk-input mk-input-static">
                    <span>Регион</span>
                    <select aria-label="Region">
                        <option>Вся Норвегия</option>
                    </select>
                </label>
                <button type="submit" class="mk-btn mk-btn-primary mk-btn-search">Найти товар</button>
            </form>
            <div class="mk-chips">
                @foreach($heroChips as $chip)
                    <span>{{ $chip }}</span>
                @endforeach
            </div>
        </section>
    </header>

    <main class="mk-main">
        <section class="mk-section mk-category-section">
            <div class="mk-categories-grid">
                @foreach($categoryTiles as $tile)
                    <a href="{{ $tile['href'] }}" class="mk-category-card">
                        <span class="mk-category-image" style="background-image:url('{{ $tile['image'] }}')"></span>
                        <span class="mk-category-name">{{ $tile['name'] }}</span>
                        <span class="mk-category-count"></span>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="mk-section mk-featured-section">
            <div class="mk-row-head">
                <h2><span>✦</span> Рекомендуемые объявления</h2>
            </div>
            <div class="mk-empty">
                <span class="mk-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 6 12 13 21 6"/></svg>
                </span>
                <div>
                    <h3>Пока нет ни одного объявления</h3>
                    <p>BiKuBe Market запускается в пилотном режиме в Narvik и Ballangen. Реальные объявления появятся здесь, когда пользователи начнут их размещать.</p>
                </div>
            </div>
        </section>

        <section class="mk-delivery-banner">
            <div>
                <h3>Доставка покупок по Narvik</h3>
                <p>Заберём у продавца и доставим быстро и безопасно.</p>
                <ul>
                    <li>От двери до двери</li>
                    <li>От 99 NOK</li>
                    <li>В тот же день</li>
                </ul>
            </div>
            <div class="mk-banner-art"></div>
        </section>

        <section class="mk-trust-section">
            <h3>Покупайте и продавайте с уверенностью</h3>
            <div class="mk-trust-grid">
                @foreach($trustCards as $card)
                    <article class="mk-tile">
                        <span class="mk-tile-bg" style="background-image:url('{{ $card['image'] }}')"></span>
                        <span class="mk-tile-overlay"></span>
                        <div class="mk-tile-content">
                            <h4>{{ $card['title'] }}</h4>
                            <p>{{ $card['text'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="mk-posting-steps">
            <h3>Разместить объявление — просто!</h3>
            <div class="mk-posting-steps-grid">
                @foreach($postingSteps as $step)
                    <article class="mk-step-card">
                        <span class="mk-step-badge">{{ $step['step'] }}</span>
                        <span class="mk-step-thumb" style="background-image:url('{{ $step['image'] }}')"></span>
                        <div class="mk-step-body">
                            <h4>{{ $step['title'] }}</h4>
                            <p>{{ $step['text'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </main>

    <footer class="mk-footer">
        <div class="mk-wrap mk-footer-grid">
            <div class="mk-footer-brand">
                <h4>BiKuBe Market</h4>
                <p>Умная доска объявлений с доставкой по Норвегии.</p>
                <div class="mk-social-row">
                    <span>f</span><span>ig</span><span>tt</span><span>yt</span>
                </div>
            </div>
            <div>
                <h5>Платформа</h5>
                <a href="/classifieds">Объявления</a>
                <a href="/services">Категории</a>
                <a href="/services/delivery">Доставка</a>
            </div>
            <div>
                <h5>Помощь</h5>
                <a href="/services">Как это работает</a>
                <a href="/login">Войти</a>
                <a href="/become-worker">Партнёрство</a>
            </div>
            <div>
                <h5>Приложение</h5>
                <div class="mk-store-row">
                    <span>App Store</span>
                    <span>Google Play</span>
                </div>
            </div>
        </div>
        <div class="mk-wrap mk-copy">
            <span>🇳🇴 Norway</span>
            <span>© {{ date('Y') }} BiKuBe Market</span>
            <span>Условия • Политика конфиденциальности</span>
        </div>
    </footer>
</div>
</body>
</html>
