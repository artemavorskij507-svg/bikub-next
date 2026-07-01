@extends('public.layouts.app')

@section('content')
    <article>
        <header class="content-hero">
            <p class="eyebrow">Not available in BiKuBe V1</p>
            <h1>This service is not open for public orders yet</h1>
            <p class="subtitle">BiKuBe V1 is limited to grocery delivery, personal errands, store pickup by link/item number, bulky delivery and small moving help in Narvik/Ballangen.</p>
        </header>

        <div class="content-body">
            <p><strong>Why:</strong> some services require legal, insurance, partner, Mattilsynet, transport, health, finance or municipal verification before they can be sold safely.</p>
            <p><strong>Not promoted in V1:</strong> restaurant meals, eco/waste pickup, senior/social care, classifieds payments/escrow, passenger transport, tow/recovery, medicine/pharmacy, alcohol/tobacco, plumbing, electrical and high work.</p>
            <p><strong>Safe next step:</strong> choose one of the V1 request paths. Unusual or risky requests require manual dispatcher review.</p>
            <p><a class="public-action" href="/#categories">See V1 services</a></p>
        </div>
    </article>
@endsection
