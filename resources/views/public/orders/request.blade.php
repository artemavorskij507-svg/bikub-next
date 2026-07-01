@extends('public.layouts.app')
@section('content')
@php
    $quoteContext = $quoteContext ?? [];
    $serviceSlug = $scenario->slug;
    $taskOptions = $quoteContext['task_options'] ?? [];
    $skipScenarioFields = [
        'pickup_address', 'dropoff_address', 'item_description', 'task_description', 'item_weight_estimate', 'floor_pickup', 'floor_dropoff',
        'elevator_available', 'rooms_count', 'inventory_notes',
    ];
@endphp
<article>
    <header class="content-hero manual-quote-hero manual-quote-hero--{{ $serviceSlug }}">
        <p class="eyebrow">{{ $quoteContext['hero_kicker'] ?? 'Manual quote request' }}</p>
        <h1>{{ $quoteContext['service_label'] ?? $scenario->title }}</h1>
        <p class="subtitle">{{ $quoteContext['hero_summary'] ?? ($quoteContext['manual_review_copy'] ?? 'Dispatcher manually reviews this request before quote, payment reservation or assignment.') }}</p>
    </header>

    <div class="content-body manual-quote-intro">
        <p><strong>Manual review:</strong> {{ $quoteContext['next_step_copy'] ?? 'BiKuBe will review the details and contact you before execution.' }}</p>
        <p><strong>Not a paid booking yet:</strong> dispatcher must confirm price and availability first. Payment is not reserved from this form.</p>
        <p><strong>BiKuBe V1 safety:</strong> {{ $quoteContext['blocked_goods_copy'] ?? 'Blocked categories are not accepted.' }}</p>
        @if(!empty($quoteContext['above_fold_cards']))
            <div class="manual-quote-cards" aria-label="Service options">
                @foreach($quoteContext['above_fold_cards'] as $card)
                    <article>
                        <strong>{{ $card['title'] }}</strong>
                        <span>{{ $card['body'] }}</span>
                    </article>
                @endforeach
            </div>
        @endif
        @if(!empty($quoteContext['checklist']))
            <div class="manual-quote-checklist">
                <strong>{{ $serviceSlug === 'moving-home' ? 'V1 limits / required details' : 'Quote checklist' }}</strong>
                <ul>
                    @foreach($quoteContext['checklist'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    @if(session('status'))<div class="content-body"><p>{{ session('status') }}</p></div>@endif
    @if($errors->any())<div class="form-errors" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    @if($scenario->fields->isEmpty())
        <div class="form-errors">Scenario intake fields are not configured yet.</div>
    @else
        <form class="request-form" method="POST" action="{{ route('public.orders.store', $scenario->slug) }}">
            @csrf
            <fieldset>
                <legend>Contact details</legend>
                <label>Name<input name="customer_name" required maxlength="255" value="{{ old('customer_name') }}"></label>
                <label>Email<input type="email" name="customer_email" maxlength="255" value="{{ old('customer_email') }}"></label>
                <label>Phone<input type="tel" name="customer_phone" maxlength="50" value="{{ old('customer_phone') }}"></label>
            </fieldset>

            <fieldset>
                <legend>Manual quote type</legend>
                <label>Request type <span aria-hidden="true">*</span>
                    <select name="intake[task_type]" required>
                        <option value="">Select request type</option>
                        @foreach($taskOptions as $optionValue => $optionLabel)
                            <option value="{{ $optionValue }}" @selected(old('intake.task_type') === $optionValue)>{{ $optionLabel }}</option>
                        @endforeach
                    </select>
                </label>

                @if($serviceSlug === 'personal-task-errand')
                    <label>Store name, if this is store pickup<input name="intake[store_name]" maxlength="255" value="{{ old('intake.store_name') }}" placeholder="Biltema, POWER, Elkjøp, Jysk..."></label>
                    <label>Product link or item number<textarea name="intake[product_link_or_item_number]" maxlength="1000" placeholder="Paste product link or item number. No official store API/partnership is claimed.">{{ old('intake.product_link_or_item_number') }}</textarea></label>
                    <label>Estimated item price (NOK)<input type="number" step="any" min="0" name="intake[estimated_item_price]" value="{{ old('intake.estimated_item_price') }}"></label>
                @endif
            </fieldset>

            <fieldset>
                <legend>Addresses and timing</legend>
                @if($serviceSlug !== 'personal-task-errand')
                    <label>Pickup address <span aria-hidden="true">*</span><input name="intake[pickup_address]" required maxlength="500" value="{{ old('intake.pickup_address') }}"></label>
                    <label>Drop-off address <span aria-hidden="true">*</span><input name="intake[dropoff_address]" required maxlength="500" value="{{ old('intake.dropoff_address') }}"></label>
                @endif

                @foreach($scenario->fields as $field)
                    @continue(in_array($field->field_key, $skipScenarioFields, true))
                    @php($name = "intake[{$field->field_key}]")
                    @php($value = old("intake.{$field->field_key}"))
                    @if($field->type === 'textarea')
                        <label>{{ $field->label }} @if($field->required)<span aria-hidden="true">*</span>@endif
                            <textarea name="{{ $name }}" maxlength="5000" @required($field->required)>{{ $value }}</textarea>
                        </label>
                    @else
                        <label>{{ $field->label }} @if($field->required)<span aria-hidden="true">*</span>@endif
                            <input
                                type="{{ match($field->type) { 'email' => 'email', 'phone' => 'tel', 'number' => 'number', 'date' => 'date', 'datetime' => 'datetime-local', default => 'text' } }}"
                                name="{{ $name }}"
                                value="{{ $value }}"
                                @required($field->required)
                                @if($field->type === 'number') step="any" @else maxlength="500" @endif
                            >
                        </label>
                    @endif
                @endforeach
            </fieldset>

            @if($serviceSlug === 'delivery-bulky')
                <fieldset>
                    <legend>Bulky item details</legend>
                    <label>Item description <span aria-hidden="true">*</span><textarea name="intake[item_description]" required maxlength="5000">{{ old('intake.item_description') }}</textarea></label>
                    <label>Dimensions, if known<input name="intake[item_dimensions]" maxlength="500" value="{{ old('intake.item_dimensions') }}" placeholder="Example: 180 x 80 x 70 cm"></label>
                    <label>Estimated weight (kg)<input type="number" step="any" min="0" name="intake[item_weight_estimate]" value="{{ old('intake.item_weight_estimate') }}"></label>
                    <label>Number of items<input type="number" min="1" max="99" name="intake[number_of_items]" value="{{ old('intake.number_of_items') }}"></label>
                    <label>Helpers needed<input name="intake[helpers_needed]" maxlength="255" value="{{ old('intake.helpers_needed') }}" placeholder="Unknown / one helper / two helpers"></label>
                    <label>Stairs / elevator notes<textarea name="intake[stairs_elevator_notes]" maxlength="1000">{{ old('intake.stairs_elevator_notes') }}</textarea></label>
                    <label>Fragile / disassembly notes<textarea name="intake[fragile_disassembly_notes]" maxlength="1000">{{ old('intake.fragile_disassembly_notes') }}</textarea></label>
                </fieldset>
            @endif

            @if($serviceSlug === 'moving-home')
                <fieldset>
                    <legend>Small moving details</legend>
                    <label>Inventory / what needs moving <span aria-hidden="true">*</span><textarea name="intake[inventory_notes]" required maxlength="5000">{{ old('intake.inventory_notes') }}</textarea></label>
                    <label>Rooms / size estimate<input type="number" step="any" min="0" name="intake[rooms_count]" value="{{ old('intake.rooms_count') }}"></label>
                    <label>Helpers needed<input name="intake[helpers_needed]" maxlength="255" value="{{ old('intake.helpers_needed') }}"></label>
                    <label>Stairs / elevator notes<textarea name="intake[stairs_elevator_notes]" maxlength="1000">{{ old('intake.stairs_elevator_notes') }}</textarea></label>
                    <label>Fragile / disassembly notes<textarea name="intake[fragile_disassembly_notes]" maxlength="1000">{{ old('intake.fragile_disassembly_notes') }}</textarea></label>
                    <label class="request-checkbox"><input type="checkbox" name="intake[small_move_confirm]" value="1" required @checked(old('intake.small_move_confirm'))><span>I confirm this is a small move request, not a large moving company/truck &gt;3.5t job.</span></label>
                </fieldset>
            @endif

            @if($serviceSlug === 'personal-task-errand')
                <fieldset>
                    <legend>Errand / pickup details</legend>
                    <label>Pickup or task address<input name="intake[pickup_address]" maxlength="500" value="{{ old('intake.pickup_address') }}"></label>
                    <label>Drop-off address, if needed<input name="intake[dropoff_address]" maxlength="500" value="{{ old('intake.dropoff_address') }}"></label>
                    <label>Task description <span aria-hidden="true">*</span><textarea name="intake[task_description]" required maxlength="5000">{{ old('intake.task_description') }}</textarea></label>
                    <label>Photos or extra item notes<textarea name="intake[fragile_disassembly_notes]" maxlength="1000">{{ old('intake.fragile_disassembly_notes') }}</textarea></label>
                </fieldset>
            @endif

            <fieldset>
                <legend>Safety and quote confirmation</legend>
                <label>Additional notes<textarea name="customer_notes" maxlength="5000">{{ old('customer_notes') }}</textarea></label>
                <label class="request-checkbox"><input type="checkbox" name="intake[blocked_goods_confirm]" value="1" required @checked(old('intake.blocked_goods_confirm'))><span>I confirm this request does not include blocked categories.</span></label>
                <label class="request-checkbox"><input type="checkbox" name="intake[manual_quote_confirm]" value="1" required @checked(old('intake.manual_quote_confirm'))><span>I understand this is manual review only. Dispatcher confirms price and availability before execution/payment.</span></label>
            </fieldset>

            <button type="submit">Submit manual quote request</button>
        </form>
    @endif
</article>
<style>
.manual-quote-hero{border-left:4px solid var(--accent);padding-left:1rem}.manual-quote-intro{display:grid;gap:1rem}.manual-quote-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(13rem,1fr));gap:.75rem;margin-top:.35rem}.manual-quote-cards article,.manual-quote-checklist{border:1px solid var(--line);border-radius:.85rem;background:rgba(37,220,145,.07);padding:.9rem}.manual-quote-cards strong{display:block;color:var(--text);font-size:1rem}.manual-quote-cards span{display:block;color:var(--muted);font-size:.92rem;margin-top:.25rem}.manual-quote-checklist strong{display:block;color:var(--accent);margin-bottom:.45rem}.manual-quote-checklist ul{display:grid;grid-template-columns:repeat(auto-fit,minmax(12rem,1fr));gap:.35rem .9rem;margin:0;padding-left:1.1rem;color:#d9e4e8}.manual-quote-hero--delivery-bulky + .manual-quote-intro .manual-quote-cards article{background:rgba(255,184,77,.08)}.manual-quote-hero--moving-home + .manual-quote-intro .manual-quote-cards article{background:rgba(80,170,255,.08)}
</style>
@endsection
