@extends('layouts.account-shell')

@section('title', 'Создать обращение')

@section('content')

<div style="max-width:42rem;margin:0 auto">

    <header style="margin-bottom:1.5rem">
        <span class="shell-eyebrow">Поддержка клиента</span>
        <h1 style="margin:.35rem 0 .4rem;font-size:clamp(1.5rem,3vw,2rem);font-weight:950">Создать обращение</h1>
        <p style="margin:0;color:var(--shell-muted)">Опишите проблему. Контекст связанного заказа будет добавлен автоматически.</p>
    </header>

    <section class="shell-card">
        <form class="shell-form" method="post" action="{{ route('account.support.store') }}">
            @csrf

            @if($order)
                <input type="hidden" name="order_id" value="{{ $order->id }}">
                <div style="padding:.75rem;border-radius:10px;border:1px solid var(--green-border);background:var(--green-dim);margin-bottom:.75rem">
                    <p style="margin:0;font-size:.82rem;color:var(--text)">
                        Обращение будет связано с вашим заказом <strong>{{ $order->order_number }}</strong>.
                    </p>
                </div>
            @endif

            <label>
                Тема <span style="color:#fca5a5">*</span>
                <input
                    name="subject"
                    required
                    maxlength="255"
                    placeholder="Кратко опишите проблему"
                    value="{{ old('subject') }}"
                >
            </label>

            @if(!$order)
            <label>
                Категория <span style="color:#fca5a5">*</span>
                <select name="category" required>
                    <option value="customer_question" @selected(old('category') === 'customer_question')>Общий вопрос</option>
                    <option value="delivery_issue" @selected(old('category') === 'delivery_issue')>Выполнение или доставка</option>
                    <option value="payment_issue" @selected(old('category') === 'payment_issue')>Оплата или резервирование</option>
                    <option value="account_access" @selected(old('category') === 'account_access')>Доступ к аккаунту</option>
                    <option value="other" @selected(old('category') === 'other')>Другое</option>
                </select>
            </label>
            @else
                <input type="hidden" name="category" value="order_issue">
            @endif

            <label>
                Сообщение <span style="color:#fca5a5">*</span>
                <textarea
                    name="summary"
                    required
                    rows="8"
                    placeholder="Что произошло, чего вы ожидали и какое решение вам нужно? Номер связанного заказа повторять не требуется."
                >{{ old('summary') }}</textarea>
            </label>

            <button type="submit" class="shell-primary">Создать обращение</button>
        </form>
    </section>

    <p style="margin:1rem 0 0;text-align:center;font-size:.82rem;color:var(--shell-muted)">
        <a href="{{ route('account.support.index') }}" style="color:var(--bkb-accent,#25dc91);text-decoration:none">
            ← Вернуться к обращениям
        </a>
    </p>

</div>
@endsection
