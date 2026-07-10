<?php

namespace App\Filament\Resources\WorkerProfiles;

use App\Filament\Resources\WorkerApplications\WorkerApplicationResource;
use App\Filament\Resources\WorkerProfiles\Pages\CreateWorkerProfile;
use App\Filament\Resources\WorkerProfiles\Pages\EditWorkerProfile;
use App\Filament\Resources\WorkerProfiles\Pages\ListWorkerProfiles;
use App\Filament\Resources\WorkerProfiles\Pages\ViewWorkerProfile;
use App\Models\WorkerProfile;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Fahiem\FilamentPinpoint\PinpointEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WorkerProfileResource extends Resource
{
    public static function canAccess(): bool { return config('database.default') === 'sqlite' && ! extension_loaded('pdo_sqlite') ? auth()->check() : (auth()->user()?->can('admin.people.view') ?? false); }
    protected static ?string $model = WorkerProfile::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;
    protected static string|\UnitEnum|null $navigationGroup = 'People';
    public static function canCreate(): bool { return false; }
    public static function getNavigationLabel(): string { return __('bikube.worker_profiles.nav_label'); }
    public static function getModelLabel(): string { return __('bikube.worker_profiles.model_label'); }
    public static function getPluralModelLabel(): string { return __('bikube.worker_profiles.plural_label'); }

    // Layout plan (redesigned edit screen — mirrors WorkerApplicationResource::form):
    // Row 1 (full width): summary header — display name, status chip, availability chip,
    //                     approved at/by, worker type, last seen, suspension/rejection reason
    //                     callout, ONE muted scope disclaimer line.
    // Row 2: Grid(lg:2)
    //   Left column:  Profile card (account, phone, area, transport, type + capability chips).
    //   Right column: Compliance gates card (localized gate rows from the read model)
    //                 + Status timeline card (WorkerStatusEvent history, localized).
    // Row 3: Editable section — safe fields only (display_name, phone, service_area,
    //        vehicle_type, worker_type); status/availability change only via header actions.
    public static function form(Schema $schema): Schema { return $schema->components([
        Text::make(self::editPanel('summary'))->columnSpanFull(),
        Grid::make(['default' => 1, 'lg' => 2])->schema([
            Group::make([
                Text::make(self::editPanel('details')),
                Text::make(self::editPanel('timeline')),
            ]),
            Group::make([
                Text::make(self::editPanel('compliance')),
            ]),
        ])->columnSpanFull(),
        Section::make(__('bikube.worker_profiles.sec_edit'))->description(__('bikube.worker_profiles.sec_edit_desc'))->columns(['default' => 1, 'md' => 2, 'xl' => 3])->collapsible()->schema([
            TextInput::make('display_name')->label(__('bikube.worker_profiles.f_display_name'))->maxLength(255),
            TextInput::make('phone')->label(__('bikube.worker_profiles.f_phone'))->tel()->maxLength(255),
            TextInput::make('service_area')->label(__('bikube.worker_profiles.f_area'))->maxLength(255),
            Select::make('vehicle_type')->label(__('bikube.worker_profiles.f_vehicle'))->options(collect(['foot', 'bike', 'scooter', 'car', 'van', 'public_transport', 'no_vehicle'])->mapWithKeys(fn ($v) => [$v => WorkerApplicationResource::vehicleLabel($v)])->all())->native(false)->placeholder('—'),
            Select::make('worker_type')->label(__('bikube.worker_profiles.f_worker_type'))->options(self::workerTypeOptions())->native(false)->required(),
        ])->disabled(fn () => ! (auth()->user()?->can('admin.people.manage') ?? false))->columnSpanFull(),
    ]); }

    private static function editPanel(string $view): \Closure { return fn (?WorkerProfile $record) => $record ? new \Illuminate\Support\HtmlString(view('filament.workers.profile.' . $view, ['record' => $record])->render()) : ''; }

    // List: card grid — name + status chip, contact/area/vehicle/type meta with colored icons,
    // capability chips, compliance disclaimer line, availability pill + approved date.
    // Hidden searchable columns keep global search working behind the custom card view.
    public static function table(Table $table): Table { return $table->persistFiltersInSession()->persistSortInSession()->persistSearchInSession()->persistColumnSearchesInSession()->persistColumnsInSession()->contentGrid(['md' => 2, 'lg' => 3])->columns([Stack::make([
        ViewColumn::make('card')->view('filament.tables.columns.worker-profile-card'),
        TextColumn::make('display_name')->searchable()->extraAttributes(['style' => 'display:none']),
        TextColumn::make('user.email')->searchable()->extraAttributes(['style' => 'display:none']),
        TextColumn::make('phone')->searchable()->extraAttributes(['style' => 'display:none']),
        TextColumn::make('service_area')->searchable()->extraAttributes(['style' => 'display:none']),
    ])])->recordActions([ActionGroup::make([ViewAction::make(), EditAction::make()])->icon('heroicon-m-ellipsis-vertical')->color('gray')->size('sm')])->filters([SelectFilter::make('status')->options(self::statusOptions())]); }

    public static function infolist(Schema $schema): Schema { return $schema->components([
        Text::make(self::editPanel('summary'))->columnSpanFull(),
        Section::make(__('bikube.worker_profiles.telemetry_title'))->description(__('bikube.worker_profiles.telemetry_desc'))->schema([
            TextEntry::make('user.email')->label(__('bikube.worker_profiles.f_account')),
            TextEntry::make('availability.status')->label(__('bikube.worker_profiles.presence'))->badge()->formatStateUsing(fn ($state) => self::availabilityLabel($state))->color(fn ($state) => $state === 'online' ? 'success' : 'gray')->placeholder(__('bikube.worker_profiles.avail_offline')),
            TextEntry::make('last_ping')->label(__('bikube.worker_profiles.latest_ping'))->state(fn (WorkerProfile $record) => $record->latestLocationPing()?->captured_at?->format('Y-m-d H:i:s') ?? __('bikube.worker_profiles.no_ping')),
        ])->columns(3),
        Section::make(__('bikube.worker_profiles.map_title'))->description(__('bikube.worker_profiles.map_desc'))->schema([
            PinpointEntry::make('latest_location')->provider('leaflet')->pins(fn (WorkerProfile $record) => ($ping = $record->latestLocationPing()) ? [['lat' => (float) $ping->latitude, 'lng' => (float) $ping->longitude, 'label' => $record->display_name ?: $record->user?->name]] : [])->height(360)->columnSpanFull(),
        ])->visible(fn (?WorkerProfile $record) => $record?->locationPings()->exists() ?? false),
    ]); }

    public static function getPages(): array { return ['index' => ListWorkerProfiles::route('/'), 'create' => CreateWorkerProfile::route('/create'), 'view' => ViewWorkerProfile::route('/{record}'), 'edit' => EditWorkerProfile::route('/{record}/edit')]; }

    public static function statusOptions(): array { return ['pending' => __('bikube.worker_profiles.status_pending'), 'approved' => __('bikube.worker_profiles.status_approved'), 'rejected' => __('bikube.worker_profiles.status_rejected'), 'suspended' => __('bikube.worker_profiles.status_suspended')]; }
    public static function statusLabel(?string $status): string { return match ($status) { 'pending' => __('bikube.worker_profiles.status_pending'), 'approved' => __('bikube.worker_profiles.status_approved'), 'rejected' => __('bikube.worker_profiles.status_rejected'), 'suspended' => __('bikube.worker_profiles.status_suspended'), default => str((string) $status)->replace('_', ' ')->title()->toString() }; }
    public static function statusShortLabel(?string $status): string { return $status === 'approved' ? __('bikube.worker_profiles.status_approved_short') : self::statusLabel($status); }
    public static function statusColor(?string $status): string { return match ($status) { 'pending' => 'warning', 'approved' => 'success', 'suspended' => 'danger', 'rejected' => 'gray', default => 'gray' }; }
    public static function availabilityLabel(?string $status): string { return $status === 'online' ? __('bikube.worker_profiles.avail_online') : __('bikube.worker_profiles.avail_offline'); }
    public static function workerTypeOptions(): array { return ['courier' => __('bikube.worker_profiles.type_courier'), 'worker' => __('bikube.worker_profiles.type_worker'), 'driver' => __('bikube.worker_profiles.type_driver')]; }
    public static function workerTypeLabel(?string $type): string { return self::workerTypeOptions()[$type] ?? str((string) $type)->replace('_', ' ')->title()->toString(); }
    public static function capabilityLabels(WorkerProfile $profile): array {
        $map = ['can_deliver' => 'delivery_bulky', 'can_move' => 'moving', 'can_handle_eco' => 'eco', 'can_do_handyman' => 'handyman', 'can_tow' => 'towing', 'can_run_errands' => 'errands'];
        return collect($map)->filter(fn ($cap, $field) => (bool) $profile->{$field})->map(fn ($cap) => WorkerApplicationResource::capabilityLabel($cap))->values()->all();
    }
    // Timeline transition values are either availability states or profile statuses.
    public static function transitionLabel(?string $value): string {
        if ($value === null || $value === '') return '—';
        if (in_array($value, ['online', 'offline'], true)) return self::availabilityLabel($value);
        return self::statusShortLabel($value);
    }
}
