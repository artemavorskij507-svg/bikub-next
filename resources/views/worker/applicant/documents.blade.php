<x-public-worker.shell title="Документы заявителя">
    <section class="docs-hero reveal">
        <div>
            <span class="kicker">PRIVATE DOCUMENT VAULT</span>
            <h1>Документы для проверки</h1>
            <p>Файлы сохраняются в private storage и доступны только заявителю и админ-проверке. Загрузка не означает approval, payout или dispatch eligibility.</p>
        </div>
        <a class="ghost-button" href="{{ route('worker.applicant.dashboard') }}">← Dashboard</a>
    </section>

    @if(session('status'))<section class="card warn reveal">{{ session('status') }}</section>@endif
    @if($errors->any())<section class="card error reveal">{{ $errors->first() }}</section>@endif

    @php
    $__docLabels = [
        'identity' => ['title' => 'Паспорт или ID-карта', 'desc' => 'Скан или фото главной страницы документа, удостоверяющего личность.'],
        'work_permission' => ['title' => 'Вид на жительство / разрешение на работу', 'desc' => 'Нужно, если вы не гражданин Норвегии/ЕЭЗ. Если не уверены — можно уточнить в поддержке.'],
        'driver_license' => ['title' => 'Водительское удостоверение', 'desc' => 'Нужно только если будете использовать личный автомобиль для доставок.'],
        'vehicle_registration' => ['title' => 'Регистрация транспортного средства', 'desc' => 'Vognkort — нужно только если используете свой автомобиль/фургон.'],
        'insurance' => ['title' => 'Страховой документ', 'desc' => 'Полис страхования (личного или транспортного), если применимо к вашей роли.'],
        'tax_information' => ['title' => 'Налоговая информация', 'desc' => 'Например, skattekort — сведения о вашем налоговом/самозанятом статусе.'],
        'other' => ['title' => 'Другой документ', 'desc' => 'Дополнительный документ, запрошенный администрацией отдельно.'],
    ];
    @endphp
    <section class="doc-grid reveal">
        @foreach($application->documents as $document)
            @php($hasFile = $document->hasMedia('worker_documents'))
            @php($__meta = $__docLabels[$document->document_type] ?? ['title' => str($document->document_type)->replace('_',' ')->title(), 'desc' => 'Уточните у поддержки, что именно нужно приложить.'])
            <article class="doc-card {{ $hasFile ? 'uploaded' : '' }}">
                <header>
                    <span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <strong>{{ $__meta['title'] }}</strong>
                    <small>{{ str($document->status)->replace('_',' ')->title() }}{{ $document->required ? ' · Обязательно' : ' · По ситуации' }}</small>
                </header>
                <div class="doc-visual" aria-hidden="true"><i></i><i></i><i></i></div>
                <p class="doc-desc">{{ $__meta['desc'] }}</p>
                <p>{{ $document->original_filename ?: 'Файл ещё не загружен.' }}</p>
                @if($document->rejection_reason)<p class="error-note">{{ $document->rejection_reason }}</p>@endif
                <form method="post" enctype="multipart/form-data" action="{{ route('worker.applicant.documents.upload',$document) }}" class="upload-form">
                    @csrf
                    <label class="drop-zone">
                        <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                        <b>{{ $hasFile ? 'Заменить файл' : 'Выбрать файл' }}</b>
                        <small>PDF/JPG/PNG/WEBP · max 10 MB</small>
                    </label>
                    <button class="button">Загрузить приватно</button>
                </form>
            </article>
        @endforeach
    </section>

    <style>
        .docs-hero{display:flex;justify-content:space-between;gap:20px;align-items:flex-start;border:1px solid var(--line);border-radius:30px;background:linear-gradient(145deg,rgba(15,23,42,.92),rgba(5,13,25,.82));box-shadow:var(--shadow);padding:clamp(22px,4vw,38px)}.docs-hero h1{font-size:clamp(34px,5vw,64px);line-height:.95;letter-spacing:-.065em;margin:12px 0}.docs-hero p{max-width:760px;color:#bed1e7;line-height:1.65}.doc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;margin-top:18px}.doc-card{position:relative;overflow:hidden;border:1px solid var(--line);border-radius:30px;background:rgba(9,18,32,.78);padding:18px;box-shadow:var(--shadow)}.doc-card.uploaded{border-color:rgba(156,255,63,.45);background:linear-gradient(145deg,rgba(156,255,63,.08),rgba(9,18,32,.78))}.doc-card header{display:grid;gap:7px}.doc-card header span{display:grid;place-items:center;width:38px;height:38px;border-radius:14px;background:rgba(156,255,63,.12);color:#eaffd7;font-weight:950}.doc-card header strong{font-size:22px;letter-spacing:-.04em}.doc-card header small{color:var(--muted)}.doc-visual{height:116px;border:1px solid rgba(255,255,255,.08);border-radius:24px;background:linear-gradient(145deg,rgba(255,255,255,.055),rgba(255,255,255,.018));margin:16px 0;padding:24px}.doc-visual i{display:block;height:9px;border-radius:999px;background:rgba(255,255,255,.15);margin:11px 0}.doc-visual i:nth-child(2){width:70%}.doc-visual i:nth-child(3){width:44%;background:rgba(156,255,63,.28)}.doc-card p{color:#bad0e8;line-height:1.5}.doc-card p.doc-desc{font-size:13px;color:#8fa6bd;margin-top:-4px}.upload-form{display:grid;gap:12px}.drop-zone{cursor:pointer;border:1px dashed rgba(156,255,63,.38);border-radius:20px;background:rgba(156,255,63,.055);padding:15px;text-align:center}.drop-zone input{display:block;width:100%;margin:0 0 9px;color:#dbeafe}.drop-zone b{display:block}.drop-zone small{color:var(--muted)}.error-note{color:#fecaca}.card.error{border-color:rgba(239,68,68,.4);background:rgba(239,68,68,.12);color:#fecaca}@media(max-width:720px){.docs-hero{display:grid}.docs-hero .ghost-button{width:100%}}
    </style>
</x-public-worker.shell>
