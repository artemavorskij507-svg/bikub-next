@php
    $bkbFlags = ['nb'=>'🇳🇴','en'=>'🇬🇧','ru'=>'🇷🇺','uk'=>'🇺🇦'];
    $bkbCurrent = app()->getLocale();
    $bkbSupported = config('bikube_locales.supported', []);
    $bkbCurrentFlag = $bkbFlags[$bkbCurrent] ?? '🌐';
@endphp
<div class="bkb-locale" data-bkb-locale>
    <button type="button" class="bkb-locale__toggle" data-locale-toggle aria-expanded="false" aria-label="{{ __('bikube.localization.choose_language') }}" title="{{ __('bikube.localization.choose_language') }}">
        <span aria-hidden="true">{{ $bkbCurrentFlag }}</span>
    </button>
    <div class="bkb-locale__panel" data-locale-panel hidden role="menu" aria-label="{{ __('bikube.localization.choose_language') }}">
        @foreach($bkbSupported as $code => $name)
            <form method="POST" action="{{ route('locale.update') }}" data-locale-form>
                @csrf
                <input type="hidden" name="locale" value="{{ $code }}">
                <button type="submit" role="menuitemradio" aria-checked="{{ $bkbCurrent === $code ? 'true' : 'false' }}" @class(['is-active' => $bkbCurrent === $code])>
                    <span aria-hidden="true">{{ $bkbFlags[$code] ?? '🌐' }}</span>
                    <span>{{ $name }}</span>
                </button>
            </form>
        @endforeach
    </div>
</div>
