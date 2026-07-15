@php
    use Illuminate\Support\Facades\Route;

    $currentRoute = Route::currentRouteName();

    $groups = [
        [
            'label' => __('bikube.os_nav.panel'),
            'route' => 'filament.admin.pages.dashboard',
            'items' => [
                ['label' => __('bikube.os_nav_items.occ'), 'description' => __('bikube.os_nav_items.occ_d'), 'route' => 'filament.admin.pages.dashboard'],
            ],
        ],
        [
            'label' => __('bikube.os_nav.operations'),
            'route' => 'filament.admin.pages.orders-hub',
            'items' => [
                ['label' => __('bikube.os_nav_items.orders_hub'), 'description' => __('bikube.os_nav_items.orders_hub_d'), 'route' => 'filament.admin.pages.orders-hub'],
                ['label' => __('bikube.os_nav_items.dispatch_center'), 'description' => __('bikube.os_nav_items.dispatch_center_d'), 'route' => 'filament.admin.pages.dispatch-center'],
                ['label' => __('bikube.os_nav_items.live_map'), 'description' => __('bikube.os_nav_items.live_map_d'), 'route' => 'filament.admin.pages.live-operations-map'],
                ['label' => __('bikube.os_nav_items.today_work'), 'description' => __('bikube.os_nav_items.today_work_d'), 'route' => 'filament.admin.pages.order-board'],
                ['label' => __('bikube.os_nav_items.problems'), 'description' => __('bikube.os_nav_items.problems_d'), 'route' => 'filament.admin.pages.support-center'],
                ['label' => __('bikube.os_nav_items.notifications_control'), 'description' => __('bikube.os_nav_items.notifications_control_d'), 'route' => 'filament.admin.pages.notifications-control'],
            ],
        ],
        [
            'label' => __('bikube.os_nav.orders'),
            'route' => 'filament.admin.resources.orders.index',
            'items' => [
                ['label' => __('bikube.os_nav_items.orders'), 'description' => __('bikube.os_nav_items.orders_d'), 'route' => 'filament.admin.resources.orders.index'],
                ['label' => __('bikube.os_nav_items.delivery_orders'), 'description' => __('bikube.os_nav_items.delivery_orders_d'), 'route' => 'filament.admin.pages.orders-hub'],
                ['label' => __('bikube.os_nav_items.quotes'), 'description' => __('bikube.os_nav_items.quotes_d'), 'route' => 'filament.admin.resources.pricing-rules.index'],
                ['label' => __('bikube.os_nav_items.invoices'), 'description' => __('bikube.os_nav_items.invoices_d'), 'route' => 'filament.admin.resources.billing-documents.index'],
                ['label' => __('bikube.os_nav_items.trackers'), 'description' => __('bikube.os_nav_items.trackers_d'), 'route' => 'filament.admin.pages.orders-hub'],
            ],
        ],
        [
            'label' => __('bikube.os_nav.dispatch'),
            'route' => 'filament.admin.pages.dispatch-center',
            'items' => [
                ['label' => __('bikube.os_nav_items.dispatch_board'), 'description' => __('bikube.os_nav_items.dispatch_board_d'), 'route' => 'filament.admin.pages.dispatch-center'],
                ['label' => __('bikube.os_nav_items.live_ops_map'), 'description' => __('bikube.os_nav_items.live_ops_map_d'), 'route' => 'filament.admin.pages.live-operations-map'],
                ['label' => __('bikube.os_nav_items.assignments'), 'description' => __('bikube.os_nav_items.assignments_d'), 'route' => 'filament.admin.pages.order-board'],
                ['label' => __('bikube.os_nav_items.routes'), 'description' => __('bikube.os_nav_items.routes_d'), 'route' => 'filament.admin.pages.operation-zones'],
            ],
        ],
        [
            'label' => __('bikube.os_nav.people'),
            'route' => 'filament.admin.pages.people-workforce',
            'items' => [
                ['label' => __('bikube.os_nav_items.workers'), 'description' => __('bikube.os_nav_items.workers_d'), 'route' => 'filament.admin.resources.worker-profiles.index'],
                ['label' => __('bikube.os_nav_items.worker_apps'), 'description' => __('bikube.os_nav_items.worker_apps_d'), 'route' => 'filament.admin.resources.worker-applications.index'],
                ['label' => __('bikube.os_nav_items.worker_docs'), 'description' => __('bikube.os_nav_items.worker_docs_d'), 'route' => 'filament.admin.resources.worker-documents.index'],
                ['label' => __('bikube.os_nav_items.payout_profiles'), 'description' => __('bikube.os_nav_items.payout_profiles_d'), 'route' => 'filament.admin.resources.worker-payout-profiles.index'],
                ['label' => __('bikube.os_nav_items.payout_reviews'), 'description' => __('bikube.os_nav_items.payout_reviews_d'), 'route' => 'filament.admin.resources.worker-payout-reviews.index'],
                ['label' => __('bikube.os_nav_items.settlement_readiness'), 'description' => __('bikube.os_nav_items.settlement_readiness_d'), 'route' => 'filament.admin.resources.worker-settlement-entries.index'],
            ],
        ],
        [
            'label' => __('bikube.os_nav.customers'),
            'route' => 'account.dashboard',
            'items' => [
                ['label' => __('bikube.os_nav_items.customers'), 'description' => __('bikube.os_nav_items.customers_d'), 'route' => 'account.dashboard'],
                ['label' => __('bikube.os_nav_items.account_orders'), 'description' => __('bikube.os_nav_items.account_orders_d'), 'route' => 'account.orders.index'],
                ['label' => __('bikube.os_nav_items.account_activity'), 'description' => __('bikube.os_nav_items.account_activity_d'), 'route' => 'account.dashboard'],
                ['label' => __('bikube.os_nav_items.support_requests'), 'description' => __('bikube.os_nav_items.support_requests_d'), 'route' => 'account.support.index'],
            ],
        ],
        [
            'label' => __('bikube.os_nav.finance'),
            'route' => 'filament.admin.pages.finance-control',
            'items' => [
                ['label' => __('bikube.os_nav_items.finance_control'), 'description' => __('bikube.os_nav_items.finance_control_d'), 'route' => 'filament.admin.pages.finance-control'],
                ['label' => __('bikube.os_nav_items.billing_docs'), 'description' => __('bikube.os_nav_items.billing_docs_d'), 'route' => 'filament.admin.resources.billing-documents.index'],
                ['label' => __('bikube.os_nav_items.payment_records'), 'description' => __('bikube.os_nav_items.payment_records_d'), 'route' => 'filament.admin.resources.payment-records.index'],
                ['label' => __('bikube.os_nav_items.settlement_entries'), 'description' => __('bikube.os_nav_items.settlement_entries_d'), 'route' => 'filament.admin.resources.worker-settlement-entries.index'],
                ['label' => __('bikube.os_nav_items.settlement_rules'), 'description' => __('bikube.os_nav_items.settlement_rules_d'), 'route' => 'filament.admin.resources.worker-settlement-rules.index'],
                ['label' => __('bikube.os_nav_items.payout_provider'), 'description' => __('bikube.os_nav_items.payout_provider_d'), 'route' => 'filament.admin.pages.payout-provider-settings'],
            ],
        ],
        [
            'label' => __('bikube.os_nav.support'),
            'route' => 'filament.admin.pages.support-center',
            'items' => [
                ['label' => __('bikube.os_nav_items.support_center'), 'description' => __('bikube.os_nav_items.support_center_d'), 'route' => 'filament.admin.pages.support-center'],
                ['label' => __('bikube.os_nav_items.support_tickets'), 'description' => __('bikube.os_nav_items.support_tickets_d'), 'route' => 'filament.admin.resources.support-tickets.index'],
            ],
        ],
        [
            'label' => __('bikube.os_nav.services'),
            'route' => 'filament.admin.pages.services-catalog',
            'items' => [
                ['label' => __('bikube.os_nav_items.svc_delivery'), 'description' => __('bikube.os_nav_items.svc_delivery_d'), 'route' => 'filament.admin.pages.services-catalog'],
                ['label' => __('bikube.os_nav_items.svc_moving'), 'description' => __('bikube.os_nav_items.svc_moving_d'), 'route' => 'filament.admin.resources.service-scenarios.index'],
                ['label' => __('bikube.os_nav_items.svc_handyman'), 'description' => __('bikube.os_nav_items.svc_handyman_d'), 'route' => 'filament.admin.resources.service-scenarios.index'],
                ['label' => __('bikube.os_nav_items.svc_classifieds'), 'description' => __('bikube.os_nav_items.svc_classifieds_d'), 'route' => 'filament.admin.resources.service-categories.index'],
                ['label' => __('bikube.os_nav_items.svc_scenarios'), 'description' => __('bikube.os_nav_items.svc_scenarios_d'), 'route' => 'filament.admin.resources.service-scenarios.index'],
            ],
        ],
        [
            'label' => __('bikube.os_nav.content'),
            'route' => 'filament.admin.pages.translation-manager',
            'items' => [
                ['label' => __('bikube.os_nav_items.translation_manager'), 'description' => __('bikube.os_nav_items.translation_manager_d'), 'route' => 'filament.admin.pages.translation-manager'],
                ['label' => __('bikube.os_nav_items.public_pages'), 'description' => __('bikube.os_nav_items.public_pages_d'), 'route' => 'filament.admin.resources.cms-pages.index'],
                ['label' => __('bikube.os_nav_items.service_content'), 'description' => __('bikube.os_nav_items.service_content_d'), 'route' => 'filament.admin.resources.service-pages.index'],
            ],
        ],
        [
            'label' => __('bikube.os_nav.system'),
            'route' => 'filament.admin.pages.system-security',
            'items' => [
                ['label' => __('bikube.os_nav_items.system_readiness'), 'description' => __('bikube.os_nav_items.system_readiness_d'), 'route' => 'filament.admin.pages.system-security'],
                ['label' => __('bikube.os_nav_items.ops_settings'), 'description' => __('bikube.os_nav_items.ops_settings_d'), 'route' => 'filament.admin.pages.operations-settings'],
                ['label' => __('bikube.os_nav_items.api_keys'), 'description' => __('bikube.os_nav_items.api_keys_d'), 'route' => 'filament.admin.pages.payment-provider-settings'],
                ['label' => __('bikube.os_nav_items.logs'), 'description' => __('bikube.os_nav_items.logs_d'), 'route' => 'filament.admin.pages.audit-log'],
                ['label' => __('bikube.os_nav_items.tech_security'), 'description' => __('bikube.os_nav_items.tech_security_d'), 'route' => 'filament.admin.pages.security-governance'],
                ['label' => __('bikube.os_nav_items.scanner_evidence'), 'description' => __('bikube.os_nav_items.scanner_evidence_d'), 'route' => 'filament.admin.pages.security-file-scanner'],
                ['label' => __('bikube.os_nav_items.mcp_control_center'), 'description' => __('bikube.os_nav_items.mcp_control_center_d'), 'route' => 'filament.admin.pages.mcp-control-center'],
            ],
        ],
    ];

    $groups = collect($groups)
        ->filter(fn (array $group): bool => Route::has($group['route']))
        ->map(function (array $group): array {
            $group['items'] = collect($group['items'])
                ->filter(fn (array $item): bool => Route::has($item['route']))
                ->values()
                ->all();

            return $group;
        })
        ->filter(fn (array $group): bool => $group['items'] !== [])
        ->values();
@endphp

<nav class="bkb-top-module-nav" aria-label="{{ __('bikube.common.module_switcher') }}">
    <div class="bkb-top-module-nav__bar">
        @foreach ($groups as $group)
            @php($isGroupActive = $currentRoute === $group['route'] || collect($group['items'])->contains(fn ($item) => $currentRoute === $item['route']))
            <div @class(['bkb-top-module-nav__group','bkb-top-module-nav__group--active' => $isGroupActive])>
                <button class="bkb-top-module-nav__trigger" type="button" aria-haspopup="true" onmousedown="event.preventDefault()">
                    <span>{{ $group['label'] }}</span>
                    <span class="bkb-top-module-nav__chevron" aria-hidden="true">&dtrif;</span>
                </button>
                <div class="bkb-top-module-nav__dropdown" role="menu">
                    @foreach ($group['items'] as $item)
                        @php($isItemActive = $currentRoute === $item['route'])
                        <a href="{{ route($item['route'], absolute: false) }}" role="menuitem" @class(['bkb-top-module-nav__dropdown-link','bkb-top-module-nav__dropdown-link--active' => $isItemActive]) @if($isItemActive) aria-current="page" @endif>
                            <strong>{{ $item['label'] }}</strong>
                            <small>{{ $item['description'] }}</small>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</nav>
