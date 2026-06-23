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
    public function deliveryCategory(PageDataBuilder $builder, KassalCatalogService $catalog): View
    {
        $scenario = ServiceScenario::active()
            ->with(['fields' => fn ($query) => $query->active()])
            ->where('slug', 'delivery')
            ->first();

        $builderPageData = $builder->forRoute('/services/delivery');

        // E1: Load real Narvik stores + grocery products from Kassal.app
        // Cache 1 hour; graceful fallback to [] if unavailable
        $kassalStores = Cache::remember('kassal:narvik_stores_delivery', 3600, function () use ($catalog) {
            try {
                return $catalog->storesNear(68.43, 17.43, 25);
            } catch (\Throwable $e) {
                return [];
            }
        });

        // Load initial grocery products for 8 key categories
        $kassalGroceries = Cache::remember('kassal:delivery_initial_products', 1800, function () use ($catalog) {
            // These terms return products with actual current_price from Kassal.app (verified)
            $searches = ['rislunsj', 'skyr', 'egg', 'ost', 'pasta', 'yoghurt',
                         'juice', 'chips', 'sjokolade', 'is', 'brød', 'pølse'];
            $products  = [];
            foreach ($searches as $term) {
                try {
                    $res = $catalog->searchProducts($term, null, 1, 6, true);
                    foreach (($res['data'] ?? []) as $p) {
                        if (!isset($p['current_price'])) continue;
                        $products[] = [
                            'id'         => $p['id'] ?? null,
                            'ean'        => $p['ean'] ?? null,
                            'title'      => $p['name'] ?? $term,
                            'subtitle'   => $p['brand'] ?? ($p['vendor'] ?? ''),
                            'price'      => number_format((float)$p['current_price'], 2) . ' NOK',
                            'price_raw'  => (float)$p['current_price'],
                            'old_price'  => null,
                            'badge'      => $p['store']['name'] ?? 'Kassal',
                            'image'      => $p['image'] ?? null,
                            'store_name' => $p['store']['name'] ?? null,
                            'store_code' => $p['store']['code'] ?? null,
                            'source'     => 'kassal',
                        ];
                    }
                } catch (\Throwable $e) {
                    // silent fallback
                }
            }
            return array_slice($products, 0, 18);
        });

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
            'scenario', 'builderPageData', 'kassalGroceries', 'storeCards'
        ));
    }

    public function create(string $serviceSlug): View
    {
        $scenario = ServiceScenario::active()->with(['fields' => fn ($query) => $query->active()])->where('slug', $serviceSlug)->firstOrFail();
        return view('public.orders.request', compact('scenario'));
    }

    public function store(Request $request, string $serviceSlug, OrderEngine $engine, PricingEngine $pricing): RedirectResponse
    {
        $scenario = ServiceScenario::active()->with(['fields' => fn ($query) => $query->active()])->where('slug', $serviceSlug)->firstOrFail();
        abort_if($scenario->fields->isEmpty(), 422, 'Scenario intake fields are not configured yet.');

        $rules = [
            'customer_name'  => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255', 'required_without:customer_phone'],
            'customer_phone' => ['nullable', 'string', 'max:50', 'required_without:customer_email'],
            'customer_notes' => ['nullable', 'string', 'max:5000'],
        ];

        foreach ($scenario->fields as $field) {
            $rules["intake.{$field->field_key}"] = $this->rulesFor($field);
        }

        $data = $request->validate($rules);
        $intake = collect($data['intake'] ?? [])->filter(fn ($value) => $value !== null && $value !== '')->all();
        $scheduledAt = collect($scenario->fields)->first(fn ($field) => in_array($field->field_key, ['delivery_window', 'preferred_time', 'preferred_date'], true));

        $order = $engine->submit($engine->createDraftFromScenario($scenario, [
            ...collect($data)->except('intake')->all(),
            'scheduled_at' => $scheduledAt ? ($intake[$scheduledAt->field_key] ?? null) : null,
            'metadata'     => ['intake' => $intake],
            'source'       => 'public',
            'locale'       => app()->getLocale(),
        ]));
        $pricing->quoteForOrder($order);

        return redirect()->route('public.orders.confirmation', $order->order_number);
    }

    public function confirmation(string $orderNumber): View
    {
        $order = \App\Models\Order::with(['scenario.fields', 'priceQuotes'])->where('order_number', $orderNumber)->firstOrFail();
        return view('public.orders.confirmation', compact('order'));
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
