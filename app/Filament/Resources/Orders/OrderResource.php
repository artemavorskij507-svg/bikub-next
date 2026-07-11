<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\User;
use App\Services\Account\CustomerOwnershipService;
use App\Services\Finance\ManualQuoteService;
use App\Support\Orders\ManualQuoteReviewPresenter;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use App\Services\Support\SupportTicketService;
use App\Filament\Resources\SupportTickets\SupportTicketResource;
use Filament\Forms\Components\Select;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Infolists\Components\TextEntry;
use Fahiem\FilamentPinpoint\PinpointEntry;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    public static function canAccess(): bool { return config('database.default') === 'sqlite' && ! extension_loaded('pdo_sqlite') ? auth()->check() : (auth()->user()?->can('admin.orders.view') ?? false); }
    protected static ?string $model = Order::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;
    protected static string|\UnitEnum|null $navigationGroup = 'Orders';
    protected static ?string $recordTitleAttribute = 'order_number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Order request')->schema([
                TextInput::make('order_number')->disabled()->dehydrated(false),
                TextInput::make('service_scenario_key')->label('Scenario')->disabled()->dehydrated(false),
                TextInput::make('customer_name')->disabled()->dehydrated(false),
                TextInput::make('customer_email')->disabled()->dehydrated(false),
                TextInput::make('customer_phone')->disabled()->dehydrated(false),
                DateTimePicker::make('scheduled_at')->seconds(false),
                Textarea::make('internal_notes')->rows(5),
            ])->columns(2),

            Section::make('Pilot Checklist — Delivery Bulky')
                ->description('Pre-dispatch safety checklist for delivery-bulky orders. All items must be confirmed before dispatch.')
                ->visible(fn (Order $record) => str_contains((string) $record->service_scenario_key, 'delivery.bulky') || str_contains((string) ($record->metadata['quote_context']['quote_type'] ?? ''), 'bulky'))
                ->collapsible()
                ->schema([
                    TextEntry::make('pilot_checklist')
                        ->label('Required before dispatch')
                        ->state(function (Order $record): string {
                            $intake = $record->metadata['intake'] ?? [];
                            $checks = [
                                'pickup_address'        => ['label' => 'Pickup address',     'value' => $intake['pickup_address'] ?? null],
                                'dropoff_address'       => ['label' => 'Drop-off address',   'value' => $intake['dropoff_address'] ?? null],
                                'item_description'      => ['label' => 'Item description',   'value' => $intake['item_description'] ?? null],
                                'item_dimensions'       => ['label' => 'Dimensions',         'value' => $intake['item_dimensions'] ?? null],
                                'item_weight_estimate'  => ['label' => 'Weight estimate',    'value' => isset($intake['item_weight_estimate']) ? $intake['item_weight_estimate'].' kg' : null],
                                'number_of_items'       => ['label' => 'Number of items',    'value' => $intake['number_of_items'] ?? null],
                                'helpers_needed'        => ['label' => 'Helpers needed',     'value' => $intake['helpers_needed'] ?? null],
                                'stairs_elevator_notes' => ['label' => 'Stairs / elevator',  'value' => $intake['stairs_elevator_notes'] ?? null],
                                'fragile_notes'         => ['label' => 'Fragile / disassembly', 'value' => $intake['fragile_disassembly_notes'] ?? null],
                                'customer_contact'      => ['label' => 'Customer contact',   'value' => $record->customer_phone ?? $record->customer_email ?? null],
                                'blocked_goods'         => ['label' => 'Blocked goods confirmed', 'value' => ($intake['blocked_goods_confirm'] ?? '') === '1' ? 'YES ✓' : 'NOT CONFIRMED'],
                                'manual_quote_confirm'  => ['label' => 'Manual quote confirmed',  'value' => ($intake['manual_quote_confirm'] ?? '') === '1' ? 'YES ✓' : 'NOT CONFIRMED'],
                                'payment_status'        => ['label' => 'Payment status',     'value' => ($record->payment_status instanceof \BackedEnum ? $record->payment_status->value : (string) $record->payment_status).' — dispatch only if: reserved'],
                            ];
                            return collect($checks)
                                ->map(fn ($c) => ($c['value'] ? '✓ ' : '⚠ MISSING  ').$c['label'].': '.($c['value'] ?: 'NOT PROVIDED'))
                                ->join("\n");
                        })
                        ->columnSpanFull(),
                    TextEntry::make('pilot_safety_rules')
                        ->label('Pilot safety rules — owner-approved commercial area only')
                        ->state("NO alcohol / tobacco / medicine / weapons / hazardous chemicals / fireworks / live animals / cash / passengers / tow.\nNO fake same-day guarantee. NO GPS tracking in V1. NO fake ETA.\nDispatch only when: payment_status = reserved + customer contact confirmed + item verified.\nCapture only with explicit owner approval after completed proof + customer confirmation.")
                        ->columnSpanFull(),
                ])->columns(1),

            Section::make('UAT / Test Order Warning')
                ->description('This section appears only for UAT test orders.')
                ->visible(fn (Order $record) => filled($record->internal_notes) && str_contains((string) $record->internal_notes, 'UAT') || filled(data_get($record->metadata, 'uat_label')))
                ->schema([
                    TextEntry::make('uat_warning')
                        ->label('⚠ TEST ORDER — DO NOT CAPTURE / DO NOT DISPATCH / DO NOT INVOICE')
                        ->state(fn (Order $record) => data_get($record->metadata, 'uat_label', 'UAT test order').' | '.$record->internal_notes)
                        ->color('danger')
                        ->columnSpanFull(),
                ])->columns(1),

            Section::make('Manual Quote Review')
                ->description('Dispatcher-readable manual quote card. Raw JSON remains below only for audit/debug.')
                ->visible(fn (?Order $record) => self::manualQuoteReviewData($record)['is_manual_quote'] ?? false)
                ->headerActions([self::manualQuotePreparationAction()])
                ->schema([
                    TextInput::make('manual_quote_title')
                        ->label('Review title')
                        ->formatStateUsing(fn ($state, ?Order $record) => self::manualQuoteReviewData($record)['title'] ?? 'Manual quote request')
                        ->disabled()
                        ->dehydrated(false),
                    TextInput::make('manual_quote_type')
                        ->label('Quote type')
                        ->formatStateUsing(fn ($state, ?Order $record) => str(self::manualQuoteReviewData($record)['quote_type'] ?? 'manual_quote')->replace('_', ' ')->title())
                        ->disabled()
                        ->dehydrated(false),
                    Textarea::make('manual_customer_need')
                        ->label('Customer need summary')
                        ->formatStateUsing(fn ($state, ?Order $record) => self::manualQuoteReviewData($record)['customer_need_summary'] ?? 'Not provided')
                        ->rows(3)
                        ->disabled()
                        ->dehydrated(false),
                    Textarea::make('manual_route')
                        ->label('Pickup / drop-off')
                        ->formatStateUsing(fn ($state, ?Order $record) => self::manualQuoteRouteText($record))
                        ->rows(3)
                        ->disabled()
                        ->dehydrated(false),
                    Textarea::make('manual_service_details')
                        ->label('Service details')
                        ->formatStateUsing(fn ($state, ?Order $record) => self::manualQuoteLines($record, 'service_details'))
                        ->rows(7)
                        ->disabled()
                        ->dehydrated(false),
                    Textarea::make('manual_pricing_inputs')
                        ->label('Pricing inputs')
                        ->formatStateUsing(fn ($state, ?Order $record) => self::manualQuoteLines($record, 'pricing_inputs'))
                        ->rows(5)
                        ->disabled()
                        ->dehydrated(false),
                    Textarea::make('manual_risk_flags')
                        ->label('Required checks / risk flags')
                        ->formatStateUsing(fn ($state, ?Order $record) => self::manualQuoteLines($record, 'risk_flags'))
                        ->rows(6)
                        ->disabled()
                        ->dehydrated(false),
                    Textarea::make('manual_blocked_confirmations')
                        ->label('Blocked goods / quote confirmations')
                        ->formatStateUsing(fn ($state, ?Order $record) => self::manualQuoteLines($record, 'blocked_confirmations'))
                        ->rows(4)
                        ->disabled()
                        ->dehydrated(false),
                    Textarea::make('manual_prepared_quote_summary')
                        ->label('Prepared quote summary')
                        ->formatStateUsing(fn ($state, ?Order $record) => self::manualQuoteLines($record, 'prepared_quote_summary'))
                        ->helperText('Prepared quote is not customer-accepted yet. Payment is still not reserved.')
                        ->rows(6)
                        ->disabled()
                        ->dehydrated(false),
                    Textarea::make('manual_payment_truth')
                        ->label('Payment truth')
                        ->formatStateUsing(fn ($state, ?Order $record) => self::manualQuoteLines($record, 'payment_truth'))
                        ->helperText('Not a paid booking yet. Payment is not reserved. Dispatcher confirms price/availability first. No capture/payout readiness is implied.')
                        ->rows(5)
                        ->disabled()
                        ->dehydrated(false),
                    Textarea::make('manual_next_action')
                        ->label('Recommended next action')
                        ->formatStateUsing(fn ($state, ?Order $record) => self::manualQuoteReviewData($record)['recommended_next_action'] ?? 'Review request manually.')
                        ->rows(2)
                        ->disabled()
                        ->dehydrated(false),
                ])->columns(2),
            Section::make('Submitted intake')->description('Validated scenario intake captured with the order.')->schema([
                Textarea::make('metadata.intake')
                    ->label('Intake payload')
                    ->formatStateUsing(fn ($state) => json_encode($state ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
                    ->rows(12)
                    ->disabled()
                    ->dehydrated(false),
            ]),
            Section::make('Latest price quote')->description('Read-only estimate. No payment provider is connected.')->schema([
                TextInput::make('estimated_total')->prefix('NOK')->disabled()->dehydrated(false),
                Textarea::make('latest_quote')
                    ->formatStateUsing(function ($state, $record) {
                        $quote = $record?->latestPriceQuote();
                        return $quote ? json_encode(['status' => $quote->status, 'currency' => $quote->currency, 'total' => $quote->total, 'breakdown' => $quote->breakdown], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'No quote generated.';
                    })->rows(10)->disabled()->dehydrated(false),
            ])->columns(2),
            Section::make('Lifecycle events')->schema([
                Textarea::make('lifecycle_events')
                    ->formatStateUsing(fn ($state, $record) => $record ? json_encode($record->events()->get(['event_type', 'from_status', 'to_status', 'created_at'])->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'No lifecycle events.')
                    ->rows(12)->disabled()->dehydrated(false),
            ]),
            Section::make('Dispatch')->description('Audit-backed dispatch state. Real browser location pings are counted; no customer tracking or map is exposed.')->schema([
                TextInput::make('dispatch_assignment')
                    ->formatStateUsing(fn ($state, $record) => $record?->activeDispatchAssignment()?->assignedUser?->name ?? 'Not assigned')
                    ->disabled()->dehydrated(false),
                Textarea::make('dispatch_events')
                    ->formatStateUsing(fn ($state, $record) => $record ? json_encode($record->dispatchEvents()->get(['event_type', 'payload', 'note', 'created_at'])->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'No dispatch events.')
                    ->rows(10)->disabled()->dehydrated(false),
                TextInput::make('location_ping_count')
                    ->label('Real location pings')
                    ->formatStateUsing(fn ($state, $record) => $record?->workerLocationPings()->count() ?? 0)
                    ->disabled()->dehydrated(false),
                TextInput::make('last_worker_progress')
                    ->label('Latest worker progress')
                    ->formatStateUsing(fn ($state, $record) => $record?->dispatchEvents()->where('event_type', 'like', 'worker.%')->first()?->event_type ?? 'No worker progress recorded')
                    ->disabled()->dehydrated(false),
            ])->columns(2),
            Section::make('Read-only foundation')->description('Lifecycle events are recorded by the Order Engine. Status transitions, payments and dispatch are intentionally not editable here.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->persistFiltersInSession()->persistSortInSession()->persistSearchInSession()->persistColumnSearchesInSession()->persistColumnsInSession()->columns([
            TextColumn::make('order_number')->searchable()->copyable(),
            TextColumn::make('scenario.title')->label('Service')->searchable(),
            TextColumn::make('service_scenario_key')->label('Scenario key')->toggleable(),
            TextColumn::make('customer_name')->searchable()->placeholder('Not provided'),
            TextColumn::make('customer_email')->searchable()->toggleable(),
            TextColumn::make('customer_phone')->searchable()->toggleable(),
            TextColumn::make('status')
                ->badge()
                ->formatStateUsing(fn ($state) => str($state instanceof \BackedEnum ? $state->value : $state)->replace('_', ' ')->title())
                ->color(fn ($state): string => match (($state instanceof \BackedEnum ? $state->value : (string) $state)) {
                    'submitted'   => 'warning',
                    'accepted'    => 'info',
                    'in_progress' => 'primary',
                    'completed'   => 'success',
                    'cancelled'   => 'danger',
                    default       => 'gray',
                }),
            TextColumn::make('payment_status')
                ->badge()
                ->formatStateUsing(fn ($state) => str($state instanceof \BackedEnum ? $state->value : $state)->replace('_', ' ')->title())
                ->color(fn ($state): string => match (($state instanceof \BackedEnum ? $state->value : (string) $state)) {
                    'not_required' => 'gray',
                    'pending'      => 'warning',
                    'reserved'     => 'success',
                    'paid'         => 'success',
                    'failed'       => 'danger',
                    'refunded'     => 'gray',
                    default        => 'gray',
                }),
            TextColumn::make('estimated_total')
                ->money('NOK')
                ->placeholder('Manual review required'),
            TextColumn::make('priceQuotes.status')
                ->label('Latest quote')
                ->badge()
                ->limitList(1)
                ->formatStateUsing(fn ($state) => match ((string) $state) {
                    'manual_review_required' => 'Manual review required',
                    'quote_prepared'         => 'Quote prepared',
                    'quote_sent'             => 'Quote sent',
                    'quote_accepted'         => 'Quote accepted',
                    'quote_declined'         => 'Quote declined',
                    'estimated'              => 'Estimated',
                    default                  => str($state)->replace('_', ' ')->title(),
                })
                ->color(fn ($state): string => match ((string) $state) {
                    'manual_review_required' => 'warning',
                    'quote_prepared'         => 'info',
                    'quote_sent'             => 'info',
                    'quote_accepted'         => 'success',
                    'quote_declined'         => 'danger',
                    'estimated'              => 'gray',
                    default                  => 'gray',
                }),
            TextColumn::make('next_action')
                ->label('Next action')
                ->state(function (Order $record): string {
                    $quoteStatus = $record->latestPriceQuote()?->status;
                    $paymentStatus = $record->payment_status instanceof \BackedEnum
                        ? $record->payment_status->value : (string) $record->payment_status;
                    $orderStatus = $record->status instanceof \BackedEnum
                        ? $record->status->value : (string) $record->status;
                    $hasOpenSupport = $record->supportTickets()
                        ->whereNotIn('status', ['resolved', 'closed'])->exists();

                    if ($hasOpenSupport) return '⚠ Resolve support blocker';
                    if ($orderStatus === 'completed') return '✓ Completed';
                    if ($orderStatus === 'cancelled') return '— Cancelled';
                    if ($quoteStatus === 'manual_review_required') return '→ Prepare quote';
                    if ($quoteStatus === 'quote_prepared' || $quoteStatus === 'quote_sent') return '⏳ Awaiting customer decision';
                    if ($quoteStatus === 'quote_accepted' && $paymentStatus === 'pending') return '💳 Payment reservation pending';
                    if ($quoteStatus === 'quote_declined') return '✕ Quote declined — follow up';
                    if ($paymentStatus === 'reserved') return '🚚 Ready for dispatch review';
                    if ($orderStatus === 'in_progress') return '📍 Monitor worker progress';
                    if ($paymentStatus === 'pending') return '⏳ Awaiting payment setup';
                    return '— Review order';
                })
                ->wrap(),
            TextColumn::make('events_count')->counts('events')->label('Events'),
            TextColumn::make('dispatch_events_count')->counts('dispatchEvents')->label('Dispatch events'),
            TextColumn::make('submitted_at')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('status')->options(array_combine(
                array_map(fn ($s) => $s->value, \App\Enums\OrderStatus::cases()),
                array_map(fn ($s) => ucfirst(str_replace('_', ' ', $s->value)), \App\Enums\OrderStatus::cases())
            )),
            SelectFilter::make('payment_status')->options([
                'not_required' => 'Not required',
                'pending'      => 'Pending — awaiting reservation',
                'reserved'     => 'Reserved',
                'paid'         => 'Paid',
                'failed'       => 'Failed',
            ]),
            SelectFilter::make('quote_status')
                ->label('Quote status')
                ->query(fn (\Illuminate\Database\Eloquent\Builder $query, array $data) => filled($data['value'])
                    ? $query->whereHas('priceQuotes', fn ($q) => $q->where('status', $data['value']))
                    : $query)
                ->options([
                    'manual_review_required' => 'Manual review required',
                    'quote_prepared'         => 'Quote prepared',
                    'quote_accepted'         => 'Quote accepted',
                    'quote_declined'         => 'Quote declined',
                    'estimated'              => 'Estimated',
                ]),
        ])->recordActions([ViewAction::make(), Action::make('create_support')->label('Create support ticket')->schema([TextInput::make('subject')->default(fn(Order $record)=>'Order issue: '.$record->order_number)->required(),Select::make('category')->options(SupportTicketResource::categories())->default('order_issue')->required(),Select::make('priority')->options(SupportTicketResource::priorities())->default('normal')->required(),Textarea::make('summary'),Textarea::make('internal_note')])->action(function(Order $record,array $data){$assignment=$record->activeDispatchAssignment();$ticket=app(SupportTicketService::class)->createTicket(['subject'=>$data['subject'],'category'=>$data['category'],'priority'=>$data['priority'],'summary'=>$data['summary']??null,'source'=>'admin','visibility'=>'internal','order_id'=>$record->id,'dispatch_assignment_id'=>$assignment?->id,'worker_profile_id'=>$assignment?->assignedUser?->workerProfile?->id],auth()->user());if(filled($data['internal_note']??null))app(SupportTicketService::class)->addMessage($ticket,['body'=>$data['internal_note'],'message_type'=>'internal_note','visibility'=>'internal'],auth()->user());redirect(SupportTicketResource::getUrl('view',['record'=>$ticket]));}), EditAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Order and real telemetry')->schema([
                TextEntry::make('order_number')->label('Order'),
                TextEntry::make('status')
                    ->badge()
                    ->color(fn ($state): string => match (($state instanceof \BackedEnum ? $state->value : (string) $state)) {
                        'submitted'   => 'warning',
                        'accepted'    => 'info',
                        'in_progress' => 'primary',
                        'completed'   => 'success',
                        'cancelled'   => 'danger',
                        default       => 'gray',
                    }),
                TextEntry::make('payment_status')
                    ->badge()
                    ->color(fn ($state): string => match (($state instanceof \BackedEnum ? $state->value : (string) $state)) {
                        'not_required' => 'gray',
                        'pending'      => 'warning',
                        'reserved'     => 'success',
                        'paid'         => 'success',
                        'failed'       => 'danger',
                        default        => 'gray',
                    }),
                TextEntry::make('next_action_label')
                    ->label('Next action')
                    ->state(function (Order $record): string {
                        $quoteStatus = $record->latestPriceQuote()?->status;
                        $paymentStatus = $record->payment_status instanceof \BackedEnum
                            ? $record->payment_status->value : (string) $record->payment_status;
                        $orderStatus = $record->status instanceof \BackedEnum
                            ? $record->status->value : (string) $record->status;
                        $hasOpenSupport = $record->supportTickets()
                            ->whereNotIn('status', ['resolved', 'closed'])->exists();

                        if ($hasOpenSupport) return '⚠ Resolve support blocker first';
                        if ($orderStatus === 'completed') return '✓ Order completed';
                        if ($orderStatus === 'cancelled') return '— Order cancelled';
                        if ($quoteStatus === 'manual_review_required') return '→ Prepare manual quote for customer';
                        if ($quoteStatus === 'quote_prepared' || $quoteStatus === 'quote_sent') return '⏳ Awaiting customer accept/decline';
                        if ($quoteStatus === 'quote_accepted' && $paymentStatus === 'pending') return '💳 Quote accepted — payment reservation not started';
                        if ($quoteStatus === 'quote_declined') return '✕ Quote declined — follow up with customer';
                        if ($paymentStatus === 'reserved') return '🚚 Payment reserved — ready for dispatch review';
                        if ($orderStatus === 'in_progress') return '📍 Monitor worker progress';
                        if ($paymentStatus === 'pending') return '⏳ Awaiting payment setup';
                        return '— Review order manually';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_starts_with($state, '⚠') => 'danger',
                        str_starts_with($state, '→') => 'warning',
                        str_starts_with($state, '💳') => 'warning',
                        str_starts_with($state, '🚚') => 'success',
                        str_starts_with($state, '✓') => 'success',
                        str_starts_with($state, '✕') => 'danger',
                        default                       => 'gray',
                    })
                    ->columnSpanFull(),
                TextEntry::make('customer_name')->label('Customer'),
                TextEntry::make('latest_ping_status')
                    ->label('Latest real GPS ping')
                    ->state(fn (Order $record) => $record->workerLocationPings()->first()?->captured_at?->format('Y-m-d H:i:s') ?? 'No real GPS ping yet'),
            ])->columns(2),

            Section::make('Pilot Checklist — Delivery Bulky')
                ->description('Pre-dispatch safety checklist for delivery-bulky orders. All items must be confirmed before dispatch.')
                ->visible(fn (Order $record) => str_contains((string) $record->service_scenario_key, 'delivery.bulky') || str_contains((string) ($record->metadata['quote_context']['quote_type'] ?? ''), 'bulky'))
                ->collapsible()
                ->schema([
                    TextEntry::make('pilot_checklist')
                        ->label('Required before dispatch')
                        ->state(function (Order $record): string {
                            $intake = $record->metadata['intake'] ?? [];
                            $checks = [
                                'pickup_address'        => ['label' => 'Pickup address',     'value' => $intake['pickup_address'] ?? null],
                                'dropoff_address'       => ['label' => 'Drop-off address',   'value' => $intake['dropoff_address'] ?? null],
                                'item_description'      => ['label' => 'Item description',   'value' => $intake['item_description'] ?? null],
                                'item_dimensions'       => ['label' => 'Dimensions',         'value' => $intake['item_dimensions'] ?? null],
                                'item_weight_estimate'  => ['label' => 'Weight estimate',    'value' => isset($intake['item_weight_estimate']) ? $intake['item_weight_estimate'].' kg' : null],
                                'number_of_items'       => ['label' => 'Number of items',    'value' => $intake['number_of_items'] ?? null],
                                'helpers_needed'        => ['label' => 'Helpers needed',     'value' => $intake['helpers_needed'] ?? null],
                                'stairs_elevator_notes' => ['label' => 'Stairs / elevator',  'value' => $intake['stairs_elevator_notes'] ?? null],
                                'fragile_notes'         => ['label' => 'Fragile / disassembly', 'value' => $intake['fragile_disassembly_notes'] ?? null],
                                'customer_contact'      => ['label' => 'Customer contact',   'value' => $record->customer_phone ?? $record->customer_email ?? null],
                                'blocked_goods'         => ['label' => 'Blocked goods confirmed', 'value' => ($intake['blocked_goods_confirm'] ?? '') === '1' ? 'YES ✓' : 'NOT CONFIRMED'],
                                'manual_quote_confirm'  => ['label' => 'Manual quote confirmed',  'value' => ($intake['manual_quote_confirm'] ?? '') === '1' ? 'YES ✓' : 'NOT CONFIRMED'],
                                'payment_status'        => ['label' => 'Payment status',     'value' => ($record->payment_status instanceof \BackedEnum ? $record->payment_status->value : (string) $record->payment_status).' — dispatch only if: reserved'],
                            ];
                            return collect($checks)
                                ->map(fn ($c) => ($c['value'] ? '✓ ' : '⚠ MISSING  ').$c['label'].': '.($c['value'] ?: 'NOT PROVIDED'))
                                ->join("\n");
                        })
                        ->columnSpanFull(),
                    TextEntry::make('pilot_safety_rules')
                        ->label('Pilot safety rules — owner-approved commercial area only')
                        ->state("NO alcohol / tobacco / medicine / weapons / hazardous chemicals / fireworks / live animals / cash / passengers / tow.\nNO fake same-day guarantee. NO GPS tracking in V1. NO fake ETA.\nDispatch only when: payment_status = reserved + customer contact confirmed + item verified.\nCapture only with explicit owner approval after completed proof + customer confirmation.")
                        ->columnSpanFull(),
                ])->columns(1),

            Section::make('UAT / Test Order Warning')
                ->description('This section appears only for UAT test orders.')
                ->visible(fn (Order $record) => filled($record->internal_notes) && str_contains((string) $record->internal_notes, 'UAT') || filled(data_get($record->metadata, 'uat_label')))
                ->schema([
                    TextEntry::make('uat_warning')
                        ->label('⚠ TEST ORDER — DO NOT CAPTURE / DO NOT DISPATCH / DO NOT INVOICE')
                        ->state(fn (Order $record) => data_get($record->metadata, 'uat_label', 'UAT test order').' | '.$record->internal_notes)
                        ->color('danger')
                        ->columnSpanFull(),
                ])->columns(1),

            Section::make('Manual Quote Review')
                ->description('Dispatcher-readable manual quote card. Raw JSON is not the primary review surface.')
                ->visible(fn (Order $record) => self::manualQuoteReviewData($record)['is_manual_quote'] ?? false)
                ->headerActions([self::manualQuotePreparationAction()])
                ->schema([
                    TextEntry::make('manual_quote_title')->label('Review title')->state(fn (Order $record) => self::manualQuoteReviewData($record)['title'] ?? 'Manual quote request'),
                    TextEntry::make('manual_quote_type')->label('Quote type')->state(fn (Order $record) => str(self::manualQuoteReviewData($record)['quote_type'] ?? 'manual_quote')->replace('_', ' ')->title()),
                    TextEntry::make('manual_customer_need')->label('Customer need summary')->state(fn (Order $record) => self::manualQuoteReviewData($record)['customer_need_summary'] ?? 'Not provided')->columnSpanFull(),
                    TextEntry::make('manual_route')->label('Pickup / drop-off')->state(fn (Order $record) => self::manualQuoteRouteText($record))->columnSpanFull(),
                    TextEntry::make('manual_service_details')->label('Service details')->state(fn (Order $record) => self::manualQuoteLines($record, 'service_details'))->columnSpanFull(),
                    TextEntry::make('manual_pricing_inputs')->label('Pricing inputs')->state(fn (Order $record) => self::manualQuoteLines($record, 'pricing_inputs'))->columnSpanFull(),
                    TextEntry::make('manual_risk_flags')->label('Required checks / risk flags')->state(fn (Order $record) => self::manualQuoteLines($record, 'risk_flags'))->columnSpanFull(),
                    TextEntry::make('manual_blocked_confirmations')->label('Blocked goods / quote confirmations')->state(fn (Order $record) => self::manualQuoteLines($record, 'blocked_confirmations'))->columnSpanFull(),
                    TextEntry::make('manual_prepared_quote_summary')->label('Prepared quote summary')->state(fn (Order $record) => self::manualQuoteLines($record, 'prepared_quote_summary'))->helperText('Prepared quote is not customer-accepted yet. Payment is still not reserved.')->columnSpanFull(),
                    TextEntry::make('manual_payment_truth')->label('Payment truth')->state(fn (Order $record) => self::manualQuoteLines($record, 'payment_truth'))->helperText('Not a paid booking yet. Payment is not reserved. Dispatcher confirms price/availability first. No capture/payout readiness is implied.')->columnSpanFull(),
                    TextEntry::make('manual_next_action')->label('Recommended next action')->state(fn (Order $record) => self::manualQuoteReviewData($record)['recommended_next_action'] ?? 'Review request manually.')->columnSpanFull(),
                ])->columns(2),
            Section::make('Customer Ownership')->description('Account access is granted only through this explicit ownership relation.')->schema([
                TextEntry::make('ownership_status')->label('Ownership status')->state(fn (Order $record) => $record->customer_id ? 'Linked' : 'Unlinked')->badge(),
                TextEntry::make('customer.name')->label('Account owner')->placeholder('Ownership not linked'),
                TextEntry::make('customer.email')->label('Owner email')->placeholder('Ownership not linked'),
                TextEntry::make('account_visibility')->label('Account visibility')->state(fn (Order $record) => $record->customer_id ? 'Visible to linked account' : 'Admin-only'),
            ])->columns(2),
            Section::make('Completion proof and customer decision')
                ->description('Read-only operational truth. Worker completion never implies customer acceptance.')
                ->schema([
                    TextEntry::make('proof_status')->label('Latest proof status')
                        ->state(fn (Order $record) => $record->completionProofs()->latest()->first()?->status ?? 'No proof submitted')->badge(),
                    TextEntry::make('proof_submitted_at')->label('Proof submitted at')
                        ->state(fn (Order $record) => $record->completionProofs()->latest()->first()?->submitted_at?->format('Y-m-d H:i:s') ?? 'Not submitted'),
                    TextEntry::make('proof_worker')->label('Proof submitter')
                        ->state(fn (Order $record) => $record->completionProofs()->latest()->first()?->worker?->name ?? 'Not recorded'),
                    TextEntry::make('customer_decision')->label('Customer decision')
                        ->state(function (Order $record): string {
                            $proof = $record->completionProofs()->latest()->first();
                            if (! $proof) return 'No proof — no customer decision';
                            if ($proof->status === 'accepted') return 'Accepted separately by customer';
                            if ($proof->status === 'disputed') return 'Disputed by customer — support/recovery required';
                            return 'Customer decision pending';
                        })->badge(),
                    TextEntry::make('customer_decision_at')->label('Customer decision at')
                        ->state(function (Order $record): string {
                            $proof = $record->completionProofs()->latest()->first();
                            return $proof?->accepted_at?->format('Y-m-d H:i:s')
                                ?? $proof?->disputed_at?->format('Y-m-d H:i:s')
                                ?? 'Not decided';
                        }),
                ])->columns(2),
            Section::make('Support')->description('Customer-linked support visibility follows the explicit order owner.')->schema([TextEntry::make('support_open')->label('Open tickets')->state(fn(Order $record)=>$record->supportTickets()->whereNotIn('status',['resolved','closed'])->count()),TextEntry::make('support_total')->label('Total tickets')->state(fn(Order $record)=>$record->supportTickets()->count()),TextEntry::make('support_latest')->label('Latest ticket')->state(fn(Order $record)=>optional($record->supportTickets()->first(),fn($t)=>$t->ticket_number.' · '.str($t->status)->replace('_',' ')->title().' · '.str($t->priority)->title().' · '.($t->assignee?->name??'Unassigned').' · '.($t->last_message_at?->diffForHumans()??'No messages'))??'No support tickets')->url(function(Order $record){$ticket=$record->supportTickets()->first();return $ticket?SupportTicketResource::getUrl('view',['record'=>$ticket]):null;}),TextEntry::make('support_all')->label('All linked tickets')->state(fn(Order $record)=>$record->supportTickets()->get()->map(fn($ticket)=>$ticket->ticket_number.' · '.str($ticket->status)->replace('_',' ')->title())->join(' | ')?:'No support tickets')])->columns(2),
            Section::make('Latest worker location')
                ->description('Read-only Leaflet map from the latest real worker_location_pings record.')
                ->schema([
                    PinpointEntry::make('latest_worker_location')
                        ->provider('leaflet')
                        ->pins(fn (Order $record) => ($ping = $record->workerLocationPings()->first()) ? [[
                            'lat' => (float) $ping->latitude,
                            'lng' => (float) $ping->longitude,
                            'label' => $record->order_number,
                        ]] : [])
                        ->height(360)
                        ->columnSpanFull(),
                ])
                ->visible(fn (Order $record) => $record->workerLocationPings()->exists()),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListOrders::route('/'), 'view' => ViewOrder::route('/{record}'), 'edit' => EditOrder::route('/{record}/edit')];
    }

    private static function manualQuoteReviewData(?Order $record): array
    {
        if (! $record) {
            return ['is_manual_quote' => false];
        }

        return app(ManualQuoteReviewPresenter::class)->present($record);
    }

    private static function manualQuoteLines(?Order $record, string $key): string
    {
        $items = self::manualQuoteReviewData($record)[$key] ?? [];

        if ($items === []) {
            return 'Not provided';
        }

        return collect($items)
            ->map(fn (array $item) => $item['label'].': '.$item['value'])
            ->join("\n");
    }

    private static function manualQuoteRouteText(?Order $record): string
    {
        $data = self::manualQuoteReviewData($record);

        return collect([
            'Pickup/from' => $data['pickup_address'] ?? null,
            'Drop-off/to' => $data['dropoff_address'] ?? null,
        ])->filter()->map(fn ($value, $label) => $label.': '.$value)->join("\n") ?: 'Not provided';
    }

    private static function manualQuotePreparationAction(): Action
    {
        return Action::make('prepare_manual_quote')
            ->label('Prepare manual quote')
            ->modalHeading('Prepare customer-facing manual quote')
            ->modalDescription('Admin-only. This prepares a quote; it does not accept it for the customer and does not reserve payment.')
            ->visible(fn (?Order $record) => self::canPrepareManualQuote($record))
            ->schema([
                TextInput::make('currency')->default('NOK')->required()->maxLength(3)->helperText('Only NOK is allowed in this slice.'),
                TextInput::make('subtotal')->label('Service subtotal')->numeric()->minValue(0)->required(),
                TextInput::make('fees_total')->label('Fees')->numeric()->minValue(0)->default(0)->required(),
                TextInput::make('tax_total')->label('Tax')->numeric()->minValue(0)->default(0)->required(),
                TextInput::make('total')->label('Total quote amount')->numeric()->minValue(0.01)->required(),
                Textarea::make('customer_note')->label('Customer-facing quote note')->maxLength(3000)->helperText('Visible in later customer quote review. Payment is not reserved yet.'),
                Textarea::make('included')->label('Included')->maxLength(2000),
                Textarea::make('excluded')->label('Excluded / conditions')->maxLength(2000),
                Textarea::make('internal_note')->label('Internal admin note')->maxLength(3000),
                DateTimePicker::make('expires_at')->label('Quote expires at')->seconds(false),
            ])
            ->action(function (Order $record, array $data): void {
                app(ManualQuoteService::class)->prepare($record, auth()->user(), $data);

                Notification::make()
                    ->title('Manual quote prepared')
                    ->body('Quote status is quote_prepared. Payment remains not reserved.')
                    ->success()
                    ->send();
            });
    }

    private static function canPrepareManualQuote(?Order $record): bool
    {
        if (! $record || ! (self::manualQuoteReviewData($record)['is_manual_quote'] ?? false)) {
            return false;
        }

        try {
            app(ManualQuoteService::class)->assertCanPrepare($record);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function ownershipActions(): array
    {
        return [
            Action::make('link_customer')
                ->label('Link customer account')
                ->schema([
                    Select::make('customer_id')->label('Customer account')->options(User::query()->orderBy('name')->pluck('email', 'id'))->searchable()->required(),
                    Textarea::make('reason')->helperText('This account will be able to view this order in /account.')->required(),
                ])
                ->action(fn (Order $record, array $data) => app(CustomerOwnershipService::class)->linkOrderToCustomer($record, User::findOrFail($data['customer_id']), auth()->user(), $data['reason']))
                ->visible(fn (Order $record) => ! $record->customer_id),
            Action::make('unlink_customer')
                ->label('Unlink customer account')
                ->color('danger')
                ->requiresConfirmation()
                ->schema([Textarea::make('reason')->required()])
                ->action(fn (Order $record, array $data) => app(CustomerOwnershipService::class)->unlinkOrderFromCustomer($record, auth()->user(), $data['reason']))
                ->visible(fn (Order $record) => (bool) $record->customer_id),
        ];
    }
}
