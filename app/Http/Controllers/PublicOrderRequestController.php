<?php

namespace App\Http\Controllers;

use App\Models\ServiceScenario;
use App\Models\ServiceScenarioField;
use App\Services\Catalog\KassalCatalogService;
use App\Services\Orders\OrderEngine;
use App\Services\Pricing\PricingEngine;
use App\Services\PublicSite\PageDataBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PublicOrderRequestController extends Controller
{
    private const MANUAL_QUOTE_SERVICE_SLUGS = [
        'personal-task-errand',
        'delivery-bulky',
        'moving-home',
    ];

    public function deliveryCategory(PageDataBuilder $builder, KassalCatalogService $catalog): View
    {
        $scenario = ServiceScenario::active()
            ->with(['fields' => fn ($query) => $query->active()])
            ->where('slug', 'delivery')
            ->first();

        $builderPageData = $builder->forRoute('/services/delivery');
        if (is_array($builderPageData)) {
            unset($builderPageData['segments']['meals']);
            if (($builderPageData['default_segment'] ?? null) === 'meals') {
                $builderPageData['default_segment'] = 'products';
            }
        }

        // Kassal remains read-only. Do not claim or render provider-backed data when the
        // runtime integration is not configured.
        $catalogAvailable = filled(config('services.kassal.api_key'));

        $kassalStores = $catalogAvailable
            ? Cache::remember('kassal:narvik_stores_delivery', 3600, function () use ($catalog) {
                try {
                    return $catalog->storesNear(68.43, 17.43, 25);
                } catch (\Throwable $e) {
                    return [];
                }
            })
            : [];

        $kassalGroceries = $catalogAvailable
            ? Cache::remember('kassal:delivery_initial_products', 1800, function () use ($catalog) {
                $searches = ['rislunsj', 'skyr', 'egg', 'ost', 'pasta', 'yoghurt',
                             'juice', 'chips', 'sjokolade', 'is', 'brød', 'pølse'];
                $products = [];
                foreach ($searches as $term) {
                    try {
                        $res = $catalog->searchProducts($term, null, 1, 6, true);
                        foreach (($res['data'] ?? []) as $p) {
                            if (! isset($p['current_price'])) continue;
                            $products[] = [
                                'id' => $p['id'] ?? null, 'ean' => $p['ean'] ?? null,
                                'title' => $p['name'] ?? $term,
                                'subtitle' => $p['brand'] ?? ($p['vendor'] ?? ''),
                                'price' => number_format((float) $p['current_price'], 2).' NOK',
                                'price_raw' => (float) $p['current_price'], 'old_price' => null,
                                'badge' => $p['store']['name'] ?? 'Kassal',
                                'image' => $p['image'] ?? null,
                                'store_name' => $p['store']['name'] ?? null,
                                'store_code' => $p['store']['code'] ?? null, 'source' => 'kassal',
                            ];
                        }
                    } catch (\Throwable $e) {
                        // Graceful empty state: never substitute invented catalogue data.
                    }
                }
                return array_slice($products, 0, 18);
            })
            : [];

        // Normalize stores for the view (name, logo, address, hours)
        $storeCards = collect($kassalStores)->map(fn($s) => [
            'id'      => $s['id'] ?? null,
            'name'    => html_entity_decode($s['name'] ?? ''),
            'group'   => $s['group'] ?? '',
            'logo'    => $s['logo'] ?? null,
            'address' => $s['address'] ?? '',
            'hours'   => $s['openingHours']['monday'] ?? null,
            'label'   => ($s['openingHours']['monday'] ?? null)
                         ? 'Ma: ' . $s['openingHours']['monday']
                         : 'Kassal-verified store',
        ])->filter(fn($s) => filled($s['name']))->values()->all();

        return view('public.categories.delivery', compact(
            'scenario', 'builderPageData', 'kassalGroceries', 'storeCards', 'catalogAvailable'
        ));
    }

    public function create(string $serviceSlug): View|RedirectResponse
    {
        if ($serviceSlug === 'delivery-groceries') {
            return redirect()->route('public.categories.delivery')
                ->with('status', 'Grocery orders start from the delivery catalog/cart/checkout flow. The generic request form is not used for grocery orders.');
        }

        abort_unless(in_array($serviceSlug, self::MANUAL_QUOTE_SERVICE_SLUGS, true), 404);

        $scenario = ServiceScenario::active()->with(['fields' => fn ($query) => $query->active()])->where('slug', $serviceSlug)->firstOrFail();
        $quoteContext = $this->quoteContext($serviceSlug);

        return view('public.orders.request', compact('scenario', 'quoteContext'));
    }

    public function store(Request $request, string $serviceSlug, OrderEngine $engine, PricingEngine $pricing): RedirectResponse
    {
        if ($serviceSlug === 'delivery-groceries') {
            return redirect()->route('public.categories.delivery')
                ->with('status', 'Grocery orders start from the delivery catalog/cart/checkout flow. The generic request form is not used for grocery orders.');
        }

        abort_unless(in_array($serviceSlug, self::MANUAL_QUOTE_SERVICE_SLUGS, true), 404);

        $scenario = ServiceScenario::active()->with(['fields' => fn ($query) => $query->active()])->where('slug', $serviceSlug)->firstOrFail();
        abort_if($scenario->fields->isEmpty(), 422, 'Scenario intake fields are not configured yet.');

        $quoteContext = $this->quoteContext($serviceSlug);
        $rules = [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255', 'required_without:customer_phone'],
            'customer_phone' => ['nullable', 'string', 'max:50', 'required_without:customer_email'],
            'customer_notes' => ['nullable', 'string', 'max:5000'],
        ];

        foreach ($scenario->fields as $field) {
            $rules["intake.{$field->field_key}"] = $this->rulesFor($field);
        }

        $rules = array_merge($rules, $this->manualQuoteRules($serviceSlug));

        $data = $request->validate($rules);
        $intake = collect($data['intake'] ?? [])
            ->merge([
                'quote_type' => $quoteContext['quote_type'],
                'manual_review_required' => true,
                'manual_review_copy' => $quoteContext['manual_review_copy'],
                'next_step_copy' => $quoteContext['next_step_copy'],
            ])
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->all();

        $scheduledAt = collect($scenario->fields)->first(fn ($field) => in_array($field->field_key, ['delivery_window', 'preferred_time', 'preferred_date'], true));

        $order = $engine->submit($engine->createDraftFromScenario($scenario, [
            ...collect($data)->except('intake')->all(),
            'scheduled_at' => $scheduledAt ? ($intake[$scheduledAt->field_key] ?? null) : null,
            'metadata' => ['intake' => $intake, 'quote_context' => $quoteContext],
            'source' => 'public_manual_quote',
            'locale' => app()->getLocale(),
        ]));
        $pricing->quoteForOrder($order);

        return redirect()->route('public.orders.confirmation', $order->order_number);
    }

    public function confirmation(string $orderNumber): View
    {
        $order = \App\Models\Order::with(['scenario.fields', 'priceQuotes'])->where('order_number', $orderNumber)->firstOrFail();
        return view('public.orders.confirmation', compact('order'));
    }

    private function quoteContext(string $serviceSlug): array
    {
        $blockedGoods = 'Blocked categories are not accepted: alcohol, tobacco, medicine/prescriptions, weapons/restricted goods, fuel/gas/hazardous chemicals, fireworks, live animals, cash handling, passenger transport, tow/recovery, medical/personal care and licensed electrical/plumbing/high work.';

        return match ($serviceSlug) {
            'personal-task-errand' => [
                'service_label' => 'Personal errands & store pickup',
                'hero_kicker' => 'Manual dispatcher review · Not a paid booking yet',
                'hero_summary' => 'Choose a normal local errand or store pickup by link/item number. BiKuBe checks the task before price, availability or execution is confirmed.',
                'quote_type' => 'personal_task_or_retail_pickup',
                'blocked_goods_copy' => $blockedGoods,
                'manual_review_copy' => 'Dispatcher manually reviews errands and store pickup requests before confirming price, availability or execution.',
                'next_step_copy' => 'BiKuBe will check the task, store/item details and blocked categories, then contact you with the next step.',
                'task_options' => ['errand' => 'Personal errand', 'retail_pickup' => 'Store pickup by link/item number'],
                'above_fold_cards' => [
                    ['title' => 'Personal errand', 'body' => 'Queue, pickup, drop-off or a normal local task. Describe exactly what must be done.'],
                    ['title' => 'Store pickup by link/item number', 'body' => 'Send store name, product link or item number and estimated price for manual quote.'],
                ],
                'checklist' => ['task description', 'store name', 'product link / item number', 'pickup/dropoff if relevant', 'estimated item price', 'blocked goods confirmation', 'manual quote confirmation'],
            ],
            'delivery-bulky' => [
                'service_label' => 'Bulky delivery quote',
                'hero_kicker' => 'Large goods · Furniture · Electronics · Building materials',
                'hero_summary' => 'Manual quote required for bulky goods because price depends on size, weight, stairs, helpers, vehicle fit and safety.',
                'quote_type' => 'bulky_delivery_manual_quote',
                'blocked_goods_copy' => $blockedGoods,
                'manual_review_copy' => 'Bulky delivery requires manual review for size, weight, stairs, helpers, vehicle fit and safety.',
                'next_step_copy' => 'Dispatcher confirms whether the item can be handled safely and sends a manual quote before execution/payment.',
                'task_options' => ['bulky_delivery' => 'Bulky delivery'],
                'above_fold_cards' => [
                    ['title' => 'Bulky delivery quote', 'body' => 'For furniture, electronics, appliances, building materials and other large local pickups.'],
                    ['title' => 'Manual quote required', 'body' => 'No instant price. Dispatcher checks dimensions, weight, floors, helpers and safety first.'],
                ],
                'checklist' => ['item description', 'dimensions / weight', 'number of items', 'pickup/dropoff', 'floor/elevator', 'helper needed', 'fragile/disassembly notes', 'blocked goods confirmation', 'manual quote confirmation'],
            ],
            'moving-home' => [
                'service_label' => 'Small moving help',
                'hero_kicker' => 'Small move only · Manual quote required',
                'hero_summary' => 'For small apartment, boxes and furniture help only. No large moving company promise, no truck >3.5t and no full commercial move in V1.',
                'quote_type' => 'small_moving_manual_quote',
                'blocked_goods_copy' => $blockedGoods,
                'manual_review_copy' => 'Small moving help is manual quote only. No large truck, no >3.5t operation and no full moving company claim in V1.',
                'next_step_copy' => 'Dispatcher checks the move size, addresses, stairs, helpers and safety before confirming a quote.',
                'task_options' => ['small_moving' => 'Small moving help'],
                'above_fold_cards' => [
                    ['title' => 'Small apartment / boxes / furniture', 'body' => 'Describe what needs moving, floors, elevator and helper needs.'],
                    ['title' => 'V1 limits', 'body' => 'No large moving company claim, no truck >3.5t, no full commercial move.'],
                ],
                'checklist' => ['from/to address', 'boxes/furniture list', 'rooms/items summary', 'floor/elevator', 'helpers needed', 'preferred date', 'small move confirmation', 'manual quote confirmation'],
            ],
        };
    }

    private function manualQuoteRules(string $serviceSlug): array
    {
        $taskTypes = match ($serviceSlug) {
            'personal-task-errand' => 'errand,retail_pickup',
            'delivery-bulky' => 'bulky_delivery',
            'moving-home' => 'small_moving',
        };

        $rules = [
            'intake.task_type' => ['required', 'string', 'in:'.$taskTypes],
            'intake.store_name' => ['nullable', 'string', 'max:255'],
            'intake.product_link_or_item_number' => ['nullable', 'string', 'max:1000'],
            'intake.estimated_item_price' => ['nullable', 'numeric', 'min:0'],
            'intake.pickup_address' => ['nullable', 'string', 'max:500'],
            'intake.dropoff_address' => ['nullable', 'string', 'max:500'],
            'intake.item_dimensions' => ['nullable', 'string', 'max:500'],
            'intake.number_of_items' => ['nullable', 'integer', 'min:1', 'max:99'],
            'intake.helpers_needed' => ['nullable', 'string', 'max:255'],
            'intake.stairs_elevator_notes' => ['nullable', 'string', 'max:1000'],
            'intake.fragile_disassembly_notes' => ['nullable', 'string', 'max:1000'],
            'intake.blocked_goods_confirm' => ['accepted'],
            'intake.manual_quote_confirm' => ['accepted'],
        ];

        if ($serviceSlug === 'delivery-bulky') {
            $rules['intake.pickup_address'] = ['required', 'string', 'max:500'];
            $rules['intake.dropoff_address'] = ['required', 'string', 'max:500'];
            $rules['intake.item_description'] = ['required', 'string', 'max:5000'];
        }

        if ($serviceSlug === 'moving-home') {
            $rules['intake.pickup_address'] = ['required', 'string', 'max:500'];
            $rules['intake.dropoff_address'] = ['required', 'string', 'max:500'];
            $rules['intake.small_move_confirm'] = ['accepted'];
        }

        return $rules;
    }

    private function rulesFor(ServiceScenarioField $field): array
    {
        $rules = [$field->required ? 'required' : 'nullable'];

        return match ($field->type) {
            'email'    => [...$rules, 'email', 'max:255'],
            'number'   => [...$rules, 'numeric'],
            'boolean'  => [...$rules, 'boolean'],
            'date', 'datetime' => [...$rules, 'date'],
            'select'   => [...$rules, 'string', 'max:255', 'in:' . implode(',', array_keys($field->options ?? []))],
            'textarea' => [...$rules, 'string', 'max:5000'],
            'phone'    => [...$rules, 'string', 'max:50'],
            default    => [...$rules, 'string', 'max:500'],
        };
    }
}
