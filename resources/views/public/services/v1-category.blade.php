@extends('public.layouts.app')

@section('content')
    <article>
        <header class="content-hero">
            <p class="eyebrow">BiKuBe V1 · Narvik/Ballangen</p>
            <h1>{{ $title }}</h1>
            <p class="subtitle">{{ $intro }}</p>
        </header>

        <div class="content-body">
            <p><strong>Local promise:</strong> Local help when you need something bought, picked up, delivered, or moved. Built for Narvik, Ankenes, Håkvik, Bjerkvik, Ballangen and nearby areas.</p>
            <p><strong>Safety:</strong> unusual or risky requests require manual review. BiKuBe V1 does not accept alcohol, tobacco, medicine/prescriptions, weapons/restricted goods, fuel/gas/hazardous chemicals, fireworks, live animals, cash handling, passenger transport, tow/recovery, medical/personal care or licensed electrical/plumbing/high work.</p>
        </div>

        <div class="content-body">
            @foreach($services as $service)
                <section style="border:1px solid rgba(148,163,184,.25);border-radius:18px;padding:1rem;margin:1rem 0;background:rgba(15,23,42,.45)">
                    <p class="eyebrow">{{ $service['scenario'] }}</p>
                    <h2>{{ $service['title'] }}</h2>
                    <p>{{ $service['what'] }}</p>
                    <p><strong>Booking:</strong> {{ $service['booking'] }}</p>
                    <p><strong>Price:</strong> {{ $service['price'] }}</p>
                    <p><a class="public-action" href="{{ $service['cta_url'] }}">{{ $service['cta_label'] }}</a></p>
                </section>
            @endforeach
        </div>
    </article>
@endsection
