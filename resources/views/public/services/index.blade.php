<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Услуги BiKuBe</title>
<meta name="description" content="Все услуги BiKuBe в одном месте — доставка, переезд, мастер на час и другое.">
<style>
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;padding:0;font-family:Inter,ui-sans-serif,system-ui,sans-serif;background:#070b14;color:#f1f5f9}
a{text-decoration:none;color:inherit}
.svc-page{min-height:100vh;min-height:100dvh;width:100%;padding:env(safe-area-inset-top) env(safe-area-inset-right) env(safe-area-inset-bottom) env(safe-area-inset-left)}
.svc-head{display:flex;align-items:center;gap:12px;padding:18px 18px 6px;max-width:1100px;margin:0 auto}
.svc-back{display:none;width:36px;height:36px;flex-shrink:0;border-radius:10px;border:1px solid rgba(148,163,184,.24);background:rgba(15,23,42,.6);align-items:center;justify-content:center;color:#cbd5e1;font-size:18px}
.svc-title{margin:0;font-size:clamp(22px,3vw,30px);font-weight:900;letter-spacing:-.01em}
.svc-sub{margin:4px 0 0;color:#94a3b8;font-size:13px;max-width:1100px;padding:0 18px;margin-left:auto;margin-right:auto}
.svc-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;max-width:1100px;margin:22px auto 40px;padding:0 18px}
.svc-card{position:relative;display:flex;flex-direction:column;justify-content:flex-end;min-height:168px;overflow:hidden;border:1px solid rgba(148,163,184,.18);border-radius:20px;background:#0f172a center/cover no-repeat;box-shadow:0 16px 38px rgba(0,0,0,.32);transition:transform .2s,border-color .2s}
.svc-card:active{transform:scale(.98)}
.svc-card::before{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(7,11,20,.05) 0%,rgba(7,11,20,.55) 55%,rgba(7,11,20,.92) 100%)}
.svc-card:hover{border-color:rgba(132,204,22,.45)}
.svc-card__body{position:relative;z-index:1;padding:14px 16px}
.svc-card__title{display:block;font-size:16px;font-weight:900;line-height:1.2;text-shadow:0 6px 18px rgba(0,0,0,.6)}
.svc-card__subtitle{display:block;margin-top:4px;font-size:11.5px;color:#cbd5e1;line-height:1.35;text-shadow:0 4px 14px rgba(0,0,0,.6)}
.svc-card__arrow{position:absolute;top:14px;right:14px;z-index:1;display:grid;width:30px;height:30px;place-items:center;border-radius:999px;background:rgba(7,11,20,.5);border:1px solid rgba(255,255,255,.16);color:#bef264;font-size:16px;backdrop-filter:blur(6px)}
.svc-card--moving{background-position:75% 35%!important}
.svc-card--handyman{background-position:85% center!important}
.svc-card--eco{background-position:78% center!important}
.svc-card--social{background-position:center 60%!important}
.svc-card--assistant{background-position:78% center!important}
.svc-card--tow{background-position:center 40%!important}
.svc-card--food{background-position:70% 50%!important}
@media(max-width:900px){
  .svc-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:560px){
  .svc-back{display:flex}
  .svc-grid{grid-template-columns:1fr;gap:12px;margin-top:16px}
  .svc-card{min-height:140px}
}
</style>
</head>
<body>
<div class="svc-page">
    <header class="svc-head">
        <a href="javascript:history.back()" class="svc-back" aria-label="Назад">&larr;</a>
        <div>
            <h1 class="svc-title">Услуги BiKuBe</h1>
        </div>
    </header>
    <p class="svc-sub">Выберите услугу — доставка, переезд, помощь по дому и другое.</p>

    <div class="svc-grid" role="list">
        @foreach($services as $service)
            <a class="svc-card svc-card--{{ $service['key'] }}" role="listitem" href="{{ $service['href'] }}" style="background-image:url('{{ $service['image'] }}')">
                <span class="svc-card__arrow" aria-hidden="true">&rarr;</span>
                <span class="svc-card__body">
                    <span class="svc-card__title">{{ $service['title'] }}</span>
                    <span class="svc-card__subtitle">{{ $service['subtitle'] }}</span>
                </span>
            </a>
        @endforeach
    </div>
</div>
</body>
</html>
