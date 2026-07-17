<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use App\Models\ServicePage;
use App\Models\ServiceScenario;
use App\Support\SeoMetadataResolver;
use Illuminate\Contracts\View\View;

class PublicCmsController extends Controller
{
    private const PUBLIC_V1_CATEGORY_SLUGS = [
        'delivery',
        'personal-task',
        'moving',
    ];

    private const PUBLIC_NOT_V1_CATEGORY_SLUGS = [
        'food',
        'tow',
        'eco',
        'classifieds',
    ];

    private const PUBLIC_V1_SERVICE_SLUGS = [
        'delivery-groceries',
        'personal-task-errand',
        'delivery-bulky',
        'moving-home',
    ];
    public function servicesIndex(): View
    {
        $services = [
            ['key' => 'delivery',    'title' => 'Доставка',               'subtitle' => 'Продукты, готовая еда, крупногабарит', 'image' => asset('images/bikube/home/v2/category-delivery.jpg'),    'href' => route('public.categories.delivery')],
            ['key' => 'moving',      'title' => 'Переезд под ключ',        'subtitle' => 'Квартиры, офисы, перевозка вещей',      'image' => asset('images/bikube/home/v2/category-moving.jpg'),      'href' => route('public.moving')],
            ['key' => 'handyman',    'title' => 'Мастер на час',           'subtitle' => 'Сборка мебели, мелкий ремонт',          'image' => asset('images/bikube/home/v2/category-handyman.jpg'),    'href' => url('/services/handyman')],
            ['key' => 'eco',         'title' => 'Эко-утилизация',          'subtitle' => 'Needs verification · not sold in V1',                  'image' => asset('images/bikube/home/v2/category-eco.jpg'),         'href' => url('/services/eco')],
            ['key' => 'social',      'title' => 'Социальная помощь',       'subtitle' => 'Поддержка и сопровождение',             'image' => asset('images/bikube/home/v2/category-social.jpg'),      'href' => route('public.social-help')],
            ['key' => 'assistant',   'title' => 'Индивидуальный помощник', 'subtitle' => 'Поручения и личные задачи',             'image' => asset('images/bikube/home/v2/category-assistant.jpg'),   'href' => route('public.personal-task')],
            ['key' => 'tow',         'title' => 'Эвакуатор',              'subtitle' => 'Not sold in V1 · legal/partner verification needed',                      'image' => asset('images/bikube/home/v2/category-tow.jpg'),         'href' => route('public.tow')],
            ['key' => 'classifieds', 'title' => 'Доска объявлений',        'subtitle' => 'No user payments/escrow in V1',               'image' => asset('images/bikube/home/v2/category-classifieds.jpg'), 'href' => url('/classifieds')],
            ['key' => 'it',          'title' => 'IT & Маркетинг',          'subtitle' => 'Цифровые услуги для бизнеса',           'image' => asset('images/bikube/home/v2/category-it.jpg'),          'href' => url('/services/it')],
            ['key' => 'food',        'title' => 'GLF MaT',                'subtitle' => 'Restaurant meals need Mattilsynet/partner readiness',   'image' => asset('images/bikube/home/v2/category-food.jpg'),        'href' => route('public.food')],
        ];

        return view('public.services.index', compact('services'));
    }

    public function page(string $slug, SeoMetadataResolver $seo): View
    {
        $locale = app()->getLocale();
        $page = CmsPage::publiclyVisible()->where('slug', $slug)->where('locale', $locale)->firstOrFail();
        $path = "/p/{$slug}";

        return view('public.cms.page', compact('page'))->with('seo', $seo->resolve($page, $path, $locale));
    }

    public function deliveryCategory(SeoMetadataResolver $seo): View
    {
        return $this->servicePage('delivery', $seo);
    }

    public function personalTaskCategory(SeoMetadataResolver $seo): View
    {
        return $this->servicePage('personal-task', $seo);
    }

    public function movingCategory(SeoMetadataResolver $seo): View
    {
        return $this->servicePage('moving', $seo);
    }

    public function unavailableCategory(SeoMetadataResolver $seo): View
    {
        unset($seo);

        return view('public.services.unavailable')->with('seo', [
            'title' => 'Service not available in BiKuBe V1',
            'description' => 'This service needs legal or operational verification before launch.',
            'canonical' => url()->current(),
        ]);
    }

    public function servicePage(string $serviceSlug, SeoMetadataResolver $seo): View
    {
        if (in_array($serviceSlug, self::PUBLIC_V1_CATEGORY_SLUGS, true)) {
            return view('public.services.v1-category', $this->v1CategoryPayload($serviceSlug))->with('seo', [
                'title' => 'BiKuBe V1 '.str($serviceSlug)->replace('-', ' ')->title(),
                'description' => 'Safe Narvik/Ballangen V1 service surface.',
                'canonical' => url("/services/{$serviceSlug}"),
            ]);
        }

        if (in_array($serviceSlug, self::PUBLIC_NOT_V1_CATEGORY_SLUGS, true)) {
            return view('public.services.unavailable')->with('seo', [
                'title' => 'Service not available in BiKuBe V1',
                'description' => 'This service needs legal or operational verification before launch.',
                'canonical' => url("/services/{$serviceSlug}"),
            ]);
        }

        if (! in_array($serviceSlug, self::PUBLIC_V1_SERVICE_SLUGS, true)) {
            return view('public.services.unavailable')->with('seo', [
                'title' => 'Service not available in BiKuBe V1',
                'description' => 'BiKuBe V1 promotes only safe Narvik/Ballangen launch services.',
                'canonical' => url("/services/{$serviceSlug}"),
            ]);
        }

        $locale = app()->getLocale();
        $page = ServicePage::publiclyVisible()->where('service_slug', $serviceSlug)->where('locale', $locale)->first();
        $path = "/services/{$serviceSlug}";

        if ($page) {
            return view('public.cms.service-page', compact('page'))->with('seo', $seo->resolve($page, $path, $locale));
        }

        $scenario = ServiceScenario::active()->with(['category', 'fields' => fn ($query) => $query->active()])->where('slug', $serviceSlug)->firstOrFail();

        return view('public.services.scenario', compact('scenario'))->with('seo', [
            'title' => $scenario->title,
            'description' => $scenario->subtitle ?: $scenario->description,
            'canonical' => url($path),
            'og_title' => $scenario->title,
            'og_description' => $scenario->subtitle ?: $scenario->description,
        ]);
    }

    private function v1CategoryPayload(string $serviceSlug): array
    {
        return match ($serviceSlug) {
            'delivery' => [
                'title' => 'Delivery in Narvik/Ballangen',
                'intro' => 'V1 delivery covers groceries and bulky/local store pickup flows only. Restaurant meals are not sold in V1.',
                'services' => [
                    [
                        'scenario' => 'delivery.groceries',
                        'title' => 'Grocery delivery',
                        'what' => 'Groceries from local stores with receipt/proof.',
                        'booking' => 'Catalog/checkout where available; dispatcher review if details are unclear.',
                        'price' => 'Estimated until store receipt confirms final amount.',
                        'cta_label' => 'Start grocery order / open catalog',
                        'cta_url' => url('/services/delivery'),
                    ],
                    [
                        'scenario' => 'delivery.bulky',
                        'title' => 'Bulky delivery',
                        'what' => 'Furniture, appliances, building materials and large local pickups.',
                        'booking' => 'Manual review for size, weight, stairs, helpers and vehicle fit.',
                        'price' => 'Manual quote; heavy/unsafe jobs may be rejected.',
                        'request_slug' => 'delivery-bulky',
                        'cta_label' => 'Request bulky manual quote',
                        'cta_url' => route('public.orders.request', ['serviceSlug' => 'delivery-bulky']),
                    ],
                ],
            ],
            'personal-task' => [
                'title' => 'Personal errands and store pickup',
                'intro' => 'V1 personal-task covers normal local errands and retail pickup by product link/item number.',
                'services' => [
                    [
                        'scenario' => 'personal-task.errand',
                        'title' => 'Personal errands',
                        'what' => 'Pick up, deliver, queue, or solve a normal local task.',
                        'booking' => 'Manual review required for unusual or sensitive requests.',
                        'price' => 'Quote/reservation before execution.',
                        'request_slug' => 'personal-task-errand',
                        'cta_label' => 'Request manual review',
                        'cta_url' => route('public.orders.request', ['serviceSlug' => 'personal-task-errand']),
                    ],
                    [
                        'scenario' => 'retail.pickup',
                        'title' => 'Store pickup by link/item number',
                        'what' => 'Biltema, POWER, Elkjøp, Jysk or other store pickup by product link/item number.',
                        'booking' => 'Manual dispatcher quote. BiKuBe does not claim official store API/partnership.',
                        'price' => 'Manual quote; store receipt is proof and store warranty rules apply.',
                        'request_slug' => 'personal-task-errand',
                        'cta_label' => 'Request store pickup quote',
                        'cta_url' => route('public.orders.request', ['serviceSlug' => 'personal-task-errand']),
                    ],
                ],
            ],
            default => [
                'title' => 'Small moving help',
                'intro' => 'V1 moving is small moving help only — no large truck, office relocation or full moving-company promise.',
                'services' => [[
                    'scenario' => 'moving.small',
                    'title' => 'Small moving help',
                    'what' => 'Small home moves, boxes and 1–2 helper jobs.',
                    'booking' => 'Manual quote only. No large truck or commercial move in V1.',
                    'price' => 'Quote after addresses, floors, items and time window are checked.',
                    'request_slug' => 'moving-home',
                    'cta_label' => 'Request small moving quote',
                    'cta_url' => route('public.orders.request', ['serviceSlug' => 'moving-home']),
                ]],
            ],
        };
    }

}
