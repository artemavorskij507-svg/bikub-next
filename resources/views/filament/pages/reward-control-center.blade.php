<x-filament-panels::page>
    @php($tabs = ['overview' => 'Oversikt', 'customers' => 'Kunder', 'operations' => 'Drift', 'control' => 'Kontroll & revisjon'])
    @php($active = $activeTab ?? 'overview')
    @php($c = $cockpit ?? [])
    @php($t = $totals ?? [])
    @php($isDraft = ($c['has_policy'] ?? false) && ($c['policy']['state'] ?? null) === 'draft')
    @php($ks = $c['kill_switch'] ?? ['engaged' => false])
    @php($reasonText = function (?string $code): string {
        return match ($code) {
            'owner_authorized_disabled_policy_initialization' => 'Eier deaktiverte program under oppsett',
            'policy_create' => 'Policy opprettet',
            'policy_submit' => 'Policy sendt til gjennomgang',
            'policy_approve' => 'Policy godkjent',
            'policy_activate' => 'Policy aktivert',
            'policy_retire' => 'Policy avsluttet',
            'kill_switch_engage' => 'Kill switch aktivert',
            'kill_switch_disengage' => 'Kill switch deaktivert',
            default => $code ?? '—',
        };
    })
    @php($chip = function (string $label, string $cls): string {
        return '<span class="bik-chip '.$cls.'">'.$label.'</span>';
    })
    <style>
        .bik-cards{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;}
        .bik-cards-2{grid-template-columns:repeat(1,minmax(0,1fr));}
        @media(min-width:600px){.bik-cards-2{grid-template-columns:repeat(2,minmax(0,1fr));}}
        @media(min-width:768px){.bik-cards{grid-template-columns:repeat(3,minmax(0,1fr));}}
        @media(min-width:1024px){.bik-cards{grid-template-columns:repeat(5,minmax(0,1fr));}.bik-cards-2{grid-template-columns:repeat(2,minmax(0,1fr));}}
        .bik-card{background:rgba(255,255,255,.9);border:1px solid rgba(0,0,0,.08);border-radius:12px;padding:12px 14px;color:#111;min-width:0;overflow-wrap:break-word;word-break:break-word;}
        .dark .bik-card{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);color:#e5e7eb;}
        .bik-chip{display:inline-flex;align-items:center;border-radius:9999px;padding:2px 8px;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;}
        .bik-red{background:#fee2e2;color:#b91c1c;}.dark .bik-red{background:rgba(239,68,68,.22);color:#fecaca;}
        .bik-green{background:#d1fae5;color:#047857;}.dark .bik-green{background:rgba(16,185,129,.22);color:#a7f3d0;}
        .bik-amber{background:#fef3c7;color:#b45309;}.dark .bik-amber{background:rgba(245,158,11,.22);color:#fde68a;}
        .bik-gray{background:#e5e7eb;color:#64748b;}.dark .bik-gray{background:rgba(255,255,255,.12);color:#cbd5e1;}
        .bik-tab{display:inline-block;border-radius:8px;padding:8px 16px;font-size:14px;font-weight:700;margin:0 6px 6px 0;text-decoration:none;}
        .bik-tab-on{background:#059669;color:#fff;box-shadow:0 6px 16px rgba(5,150,105,.35);outline:2px solid #34d399;}
        .bik-tab-off{background:rgba(255,255,255,.6);color:#475569;}.dark .bik-tab-off{background:rgba(255,255,255,.1);color:#cbd5e1;}
        .bik-panel{background:rgba(255,255,255,.9);border:1px solid rgba(0,0,0,.08);border-radius:12px;overflow:hidden;margin-top:12px;color:#111;min-width:0;overflow-wrap:break-word;}
        .dark .bik-panel{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);color:#e5e7eb;}
        .bik-panel-h{padding:10px 14px;font-weight:700;font-size:14px;border-bottom:1px solid rgba(0,0,0,.08);}.dark .bik-panel-h{border-color:rgba(255,255,255,.12);}
        .bik-table{width:100%;border-collapse:collapse;font-size:13px;}
        .bik-table th{text-align:left;padding:8px 14px;font-size:11px;text-transform:uppercase;color:#64748b;}.dark .bik-table th{color:#94a3b8;}
        .bik-table td{padding:8px 14px;border-top:1px solid rgba(0,0,0,.06);min-width:0;overflow-wrap:break-word;word-break:break-word;}.dark .bik-table td{border-color:rgba(255,255,255,.06);}
        .bik-banner{border-radius:12px;padding:12px 14px;font-size:13px;font-weight:600;margin-bottom:12px;display:flex;gap:8px;align-items:flex-start;flex-wrap:wrap;}
        .bik-banner-amber{background:#fef3c7;color:#92400e;border:1px solid #fcd34d;}.dark .bik-banner-amber{background:rgba(245,158,11,.18);color:#fde68a;border-color:rgba(245,158,11,.4);}
        .bik-banner-red{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;}.dark .bik-banner-red{background:rgba(239,68,68,.18);color:#fecaca;border-color:rgba(239,68,68,.4);}
        .bik-banner-green{background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;}.dark .bik-banner-green{background:rgba(16,185,129,.18);color:#a7f3d0;}
        .bik-badge{background:rgba(0,0,0,.06);border-radius:6px;padding:2px 6px;font-size:11px;font-weight:600;}.dark .bik-badge{background:rgba(255,255,255,.12);}
        .bik-pill{display:inline-block;border-radius:6px;padding:1px 6px;font-size:11px;font-weight:700;}
    </style>

    <div style="font-family:ui-sans-serif,system-ui,sans-serif;">
        {{-- Observe-only banner --}}
        <div class="bik-banner bik-banner-amber">
            <span style="font-size:16px;">🔒</span>
            <span>Produksjon deaktivert — kun observasjon. Ingen policy, tildelinger, innløsninger eller sikkerhetstilstand kan opprettes, redigeres, godkjennes, aktiveres eller avsluttes her.</span>
        </div>

        {{-- Draft status banner --}}
        @if($isDraft)
            <div class="bik-banner bik-banner-red">
                <span class="bik-pill bik-red">Utkast</span>
                <span class="bik-pill bik-gray">Ikke aktiv</span>
                <span class="bik-pill bik-gray">Ingen økonomiske operasjoner</span>
                <span>Belønningsprogram v{{ $c['policy']['version'] ?? 1 }} er konfigurert, men ikke aktivt. Opptjening, innløsning og poeng er fullstendig deaktivert.</span>
            </div>
        @endif

        {{-- Styled tabs --}}
        <div style="margin-bottom:4px;">
            @foreach($tabs as $key => $label)
                @php($url = \Illuminate\Support\Facades\Request::url().'?activeTab='.$key)
                <a href="{{ $url }}" class="bik-tab {{ $active === $key ? 'bik-tab-on' : 'bik-tab-off' }}">{{ $label }}</a>
            @endforeach
        </div>

        {{-- =============== OVERVIEW =============== --}}
        @if($active === 'overview')
            <div class="bik-cards">
                <div class="bik-card">
                    <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#64748b;">Programstatus</div>
                    <div style="margin-top:4px;">{!! $chip('Utkast', 'bik-amber') !!}</div>
                    <div style="margin-top:4px;font-size:11px;color:#64748b;">Versjon {{ $c['policy']['version'] ?? '—' }} · {{ ($c['program_enabled'] ?? false) ? 'aktivert' : 'deaktivert' }}</div>
                </div>

                <div class="bik-card">
                    <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#64748b;">Kill switch</div>
                    <div style="margin-top:4px;">{!! $chip(($ks['engaged'] ?? false) ? 'Aktivert' : 'Deaktivert', ($ks['engaged'] ?? false) ? 'bik-red' : 'bik-green') !!}</div>
                    <div style="margin-top:4px;font-size:11px;color:#64748b;" title="{{ $ks['reason'] ?? '' }}">Gen {{ $ks['generation'] ?? '—' }} · {{ $reasonText($ks['reason'] ?? null) }}</div>
                </div>

                <div class="bik-card">
                    <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#64748b;">Opptjening</div>
                    <div style="margin-top:4px;">{!! $chip(($c['earning_enabled'] ?? false) ? 'På' : 'Av', ($c['earning_enabled'] ?? false) ? 'bik-green' : 'bik-red') !!}</div>
                    <div style="margin-top:4px;font-size:11px;color:#64748b;">Grense {{ number_format($c['per_user_monthly_cap_points'] ?? 0) }}/mnd</div>
                </div>

                <div class="bik-card">
                    <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#64748b;">Innløsning</div>
                    <div style="margin-top:4px;">{!! $chip(($c['redemption_enabled'] ?? false) ? 'På' : 'Av', ($c['redemption_enabled'] ?? false) ? 'bik-green' : 'bik-red') !!}</div>
                    <div style="margin-top:4px;font-size:11px;color:#64748b;">Henvisninger {{ ($c['referrals_enabled'] ?? false) ? 'på' : 'av' }}</div>
                </div>

                <div class="bik-card">
                    <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#64748b;">Budsjett (øre)</div>
                    <div style="margin-top:4px;font-size:18px;font-weight:800;">{{ number_format($c['monthly_budget_used_ore'] ?? 0) }} <span style="font-size:12px;font-weight:500;color:#9ca3af;">/ {{ number_format($c['monthly_budget_ore'] ?? 0) }}</span></div>
                    @php($bpc = ($c['monthly_budget_ore'] ?? 0) > 0 ? min(100, (int) (100 * ($c['monthly_budget_used_ore'] ?? 0) / $c['monthly_budget_ore'])) : 0)
                    <div style="margin-top:4px;height:6px;width:100%;border-radius:9999px;background:rgba(0,0,0,.08);overflow:hidden;"><div style="height:100%;width:{{ $bpc }}%;background:#10b981;border-radius:9999px;"></div></div>
                </div>

                <div class="bik-card">
                    <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#64748b;">Kohorte</div>
                    <div style="margin-top:4px;font-size:18px;font-weight:800;">{{ number_format($c['cohort_approved'] ?? 0) }} <span style="font-size:12px;font-weight:500;color:#9ca3af;">/ {{ number_format($c['cohort_limit'] ?? 0) }}</span></div>
                    <div style="margin-top:4px;font-size:11px;color:#64748b;">{{ ($c['cohort_enforced'] ?? false) ? 'håndhevet' : 'åpent' }}</div>
                </div>

                <div class="bik-card">
                    <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#64748b;">Venter</div>
                    <div style="margin-top:4px;font-size:18px;font-weight:800;">{{ number_format($t['pending'] ?? 0) }}</div>
                    <div style="margin-top:4px;font-size:11px;color:#64748b;">poeng venter</div>
                </div>

                <div class="bik-card">
                    <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#64748b;">Tilgjengelig</div>
                    <div style="margin-top:4px;font-size:18px;font-weight:800;">{{ number_format($t['available'] ?? 0) }}</div>
                    <div style="margin-top:4px;font-size:11px;color:#64748b;">{{ number_format($t['users'] ?? 0) }} brukere</div>
                </div>

                <div class="bik-card" title="Reserverte poeng holdes tilbake til pilotkohorte er godkjent (kun observasjon).">
                    <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#64748b;">Reservert</div>
                    <div style="margin-top:4px;">{!! $chip('Skjult', 'bik-gray') !!}</div>
                    <div style="margin-top:4px;font-size:11px;color:#64748b;">til kohorte er godkjent</div>
                </div>

                <div class="bik-card">
                    <div style="font-size:11px;font-weight:600;text-transform:uppercase;color:#64748b;">Gjeld</div>
                    <div style="margin-top:4px;font-size:18px;font-weight:800;{{ ($t['debt'] ?? 0) > 0 ? 'color:#dc2626;' : '' }}">{{ number_format($t['debt'] ?? 0) }}</div>
                    <div style="margin-top:4px;font-size:11px;color:#64748b;">poeng skyldig</div>
                </div>
            </div>

            {{-- Recent important events --}}
            <div class="bik-panel">
                <div class="bik-panel-h">Viktige hendelser</div>
                <div style="overflow-x:auto;">
                    <table class="bik-table">
                        <thead><tr><th>Tid</th><th>Hendelse</th><th>Bruker</th><th>Detalj</th></tr></thead>
                        <tbody>
                        @forelse($audits as $row)
                            <tr>
                                <td style="white-space:nowrap;color:#64748b;">{{ is_object($row->created_at) ? ($row->created_at->format('Y-m-d H:i') ?? '—') : ($row->created_at ?? '—') }}</td>
                                <td><span class="bik-badge">{{ str_replace('reward_', '', $row->type) }}</span></td>
                                <td>{{ $row->customer }}</td>
                                <td style="color:#64748b;" title="{{ $row->detail }}">{{ $row->detail }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="padding:24px;text-align:center;color:#64748b;">Ingen nylige hendelser.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        {{-- =============== CUSTOMERS =============== --}}
        @elseif($active === 'customers')
            <div class="bik-panel">
                <div class="bik-panel-h">Kunder</div>
                <div style="overflow-x:auto;">
                    <table class="bik-table">
                        <thead><tr><th>Bruker</th><th>Saldo</th><th>Venter</th><th>Opptjent</th><th>Brukt</th><th>Gjeld</th><th></th></tr></thead>
                        <tbody>
                        @forelse($balancesItems as $b)
                            <tr>
                                <td><div style="font-weight:600;">{{ $b->user?->name ?? 'Bruker #'.$b->user_id }}</div><div style="font-size:11px;color:#64748b;">{{ $b->user?->email ?? '' }}</div></td>
                                <td>{{ number_format($b->points_balance) }}</td>
                                <td>{{ number_format($b->points_pending) }}</td>
                                <td>{{ number_format($b->points_lifetime_earned) }}</td>
                                <td>{{ number_format($b->points_lifetime_spent) }}</td>
                                <td style="{{ $b->points_debt > 0 ? 'color:#dc2626;' : '' }}">{{ number_format($b->points_debt) }}</td>
                                <td><a href="/admin/rewards-customer-detail?userId={{ $b->user_id }}" style="color:#059669;font-weight:600;text-decoration:underline;">Vis</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" style="padding:24px;text-align:center;color:#64748b;">Ingen kundebalanser ennå.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if($balancesLastPage > 1)
                <div style="display:flex;gap:8px;padding:10px 14px;border-top:1px solid rgba(0,0,0,.08);font-size:13px;">
                    @if($balancesPage > 1)<a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=customers&page={{ $balancesPage - 1 }}" class="bik-tab-off bik-tab">← Forrige</a>@endif
                    <span style="padding:8px 4px;">Side {{ $balancesPage }} / {{ $balancesLastPage }}</span>
                    @if($balancesPage < $balancesLastPage)<a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=customers&page={{ $balancesPage + 1 }}" class="bik-tab-off bik-tab">Neste →</a>@endif
                </div>
                @endif
            </div>

        {{-- =============== OPERATIONS =============== --}}
        @elseif($active === 'operations')
            @php($txnTypes = ['all' => 'Alle', 'grant' => 'Tildelinger', 'ledger' => 'Ledger', 'redemption' => 'Innløsninger', 'reversal' => 'Tilbakeføringer'])
            <div style="margin-bottom:8px;">
                @foreach($txnTypes as $k => $l)
                    <a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=operations&txnType={{ $k }}" class="bik-tab {{ ($txnType ?? 'all') === $k ? 'bik-tab-on' : 'bik-tab-off' }}">{{ $l }}</a>
                @endforeach
            </div>
            <div class="bik-panel">
                <div class="bik-panel-h">Transaksjoner</div>
                <div style="overflow-x:auto;">
                    <table class="bik-table">
                        <thead><tr><th>Tid</th><th>Type</th><th>Bruker</th><th>Detalj</th><th>Tilstand</th></tr></thead>
                        <tbody>
                        @forelse($rowsItems as $row)
                            <tr>
                                <td style="white-space:nowrap;color:#64748b;">{{ is_object($row->created_at) ? ($row->created_at->format('Y-m-d H:i') ?? '—') : ($row->created_at ?? '—') }}</td>
                                <td><span class="bik-badge" style="text-transform:uppercase;">{{ $row->type }}</span></td>
                                <td>{{ $row->customer }}</td>
                                <td style="color:#64748b;">{{ $row->detail }}</td>
                                <td>{{ $row->state ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="padding:24px;text-align:center;color:#64748b;">Ingen transaksjoner for dette filteret.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if($rowsLastPage > 1)
                <div style="display:flex;gap:8px;padding:10px 14px;border-top:1px solid rgba(0,0,0,.08);font-size:13px;">
                    @if($rowsPage > 1)<a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=operations&txnType={{ $txnType }}&page={{ $rowsPage - 1 }}" class="bik-tab-off bik-tab">← Forrige</a>@endif
                    <span style="padding:8px 4px;">Side {{ $rowsPage }} / {{ $rowsLastPage }}</span>
                    @if($rowsPage < $rowsLastPage)<a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=operations&txnType={{ $txnType }}&page={{ $rowsPage + 1 }}" class="bik-tab-off bik-tab">Neste →</a>@endif
                </div>
                @endif
            </div>

        {{-- =============== CONTROL & AUDIT =============== --}}
        @elseif($active === 'control')
            <div class="bik-cards-2">
                <div class="bik-panel">
                    <div class="bik-panel-h">Policyer</div>
                    <div style="padding:12px;display:flex;flex-direction:column;gap:8px;">
                        @forelse($policies as $policy)
                            <article style="border:1px solid rgba(0,0,0,.08);border-radius:8px;padding:12px;">
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                                    <div><span style="font-weight:700;font-size:15px;">Versjon {{ $policy->version }}</span> {!! $chip($policy->state === 'draft' ? 'Utkast' : $policy->state, $policy->state === 'draft' ? 'bik-amber' : 'bik-green') !!}</div>
                                    <div style="font-size:11px;color:#64748b;">Gyldig fra {{ $policy->effective_from?->format('Y-m-d H:i') ?? '—' }}</div>
                                </div>
                                <details style="margin-top:8px;border-radius:8px;background:rgba(0,0,0,.04);padding:8px;"><summary style="cursor:pointer;font-size:11px;font-weight:600;">Uendrede regler</summary><pre style="margin-top:8px;overflow-x:auto;white-space:pre-wrap;font-size:11px;">{{ json_encode($policy->rules ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></details>
                            </article>
                        @empty
                            <div style="border:1px dashed rgba(0,0,0,.2);border-radius:8px;padding:16px;font-size:13px;color:#64748b;">Ingen databasepolicy finnes.</div>
                        @endforelse
                        <div style="background:rgba(0,0,0,.04);border-radius:8px;padding:8px;font-size:11px;"><span style="font-weight:700;">Legacy-config fallback:</span> {{ $legacy ? 'til stede' : 'fraværende' }}</div>
                    </div>
                </div>

                <div class="bik-panel">
                    <div class="bik-panel-h">Sikkerhetskontroll</div>
                    <div style="padding:12px;display:flex;flex-direction:column;gap:8px;font-size:13px;">
                        @if(($c['has_policy'] ?? false) === false)
                            <div class="bik-banner bik-banner-amber" style="margin:0;"><span style="font-weight:700;">Ingen sikkerhetstilstand</span> — ingen policy finnes; kjøretid forblir feiler lukket.</div>
                        @else
                            <div class="bik-banner bik-banner-green" style="margin:0;">{!! $chip('OK', 'bik-green') !!} Sikkerhetstilstand lagret for policy v{{ $c['policy']['version'] ?? '—' }} ({{ strtoupper($c['policy']['state'] ?? 'draft') }}).</div>
                        @endif
                        <div style="display:flex;justify-content:space-between;"><span style="font-size:11px;text-transform:uppercase;color:#64748b;">Kilde</span><span style="font-weight:700;">database_policy</span></div>
                        <div style="display:flex;justify-content:space-between;"><span style="font-size:11px;text-transform:uppercase;color:#64748b;">Holdning</span><span style="font-weight:700;">Feiler lukket</span></div>
                        <div style="display:flex;justify-content:space-between;"><span style="font-size:11px;text-transform:uppercase;color:#64748b;">Kill switch</span>{!! $chip(($ks['engaged'] ?? false) ? 'Aktivert' : 'Deaktivert', ($ks['engaged'] ?? false) ? 'bik-red' : 'bik-green') !!}</div>
                        @if($ks['reason'] ?? null)<div style="display:flex;justify-content:space-between;"><span style="font-size:11px;text-transform:uppercase;color:#64748b;">Årsak</span><span style="font-size:11px;color:#64748b;" title="{{ $ks['reason'] }}">{{ $reasonText($ks['reason']) }}</span></div>@endif
                        <div style="display:flex;justify-content:space-between;"><span style="font-size:11px;text-transform:uppercase;color:#64748b;">Budsjett</span><span style="font-weight:700;">{{ number_format($c['monthly_budget_used_ore'] ?? 0) }} / {{ number_format($c['monthly_budget_ore'] ?? 0) }} øre</span></div>
                    </div>
                </div>

                <div class="bik-panel">
                    <div class="bik-panel-h">Avviksoppgjør — kun problemer</div>
                    <div style="padding:12px;">
                        <div style="margin-bottom:8px;font-size:13px;color:#64748b;">Omfang: {{ $report['scope'] ?? 'globalt' }} · Brukere: {{ $report['summary']['users'] ?? 0 }} · Avvik: <span style="{{ ($report['summary']['anomalies'] ?? 0) ? 'font-weight:700;color:#dc2626;' : 'color:#059669;' }}">{{ $report['summary']['anomalies'] ?? 0 }}</span></div>
                        @if(($report['anomalies'] ?? []) === [])
                            <div class="bik-banner" style="margin:0;background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;">Ingen avviksoppgjør oppdaget.</div>
                        @else
                            <div style="overflow-x:auto;">
                                <table class="bik-table">
                                    <thead><tr><th>Kode</th><th>Bruker</th><th>Forventet</th><th>Faktisk</th></tr></thead>
                                    <tbody>
                                    @foreach($report['anomalies'] as $a)
                                        <tr><td style="font-family:monospace;font-size:11px;">{{ $a['code'] }}</td><td>{{ $a['user_id'] }}</td><td style="font-family:monospace;font-size:11px;">{{ is_scalar($a['expected']) ? $a['expected'] : json_encode($a['expected']) }}</td><td style="font-family:monospace;font-size:11px;">{{ is_scalar($a['actual']) ? $a['actual'] : json_encode($a['actual']) }}</td></tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="bik-panel">
                    <div class="bik-panel-h">Samlet revisjonslogg</div>
                    <div style="overflow-x:auto;">
                        <table class="bik-table">
                            <thead><tr><th>Tid</th><th>Handling</th><th>Aktor</th><th>Enhet</th><th>Årsak</th></tr></thead>
                            <tbody>
                            @forelse($audits as $audit)
                                <tr>
                                    <td style="white-space:nowrap;color:#64748b;">{{ is_object($audit->created_at) ? ($audit->created_at->format('Y-m-d H:i') ?? '—') : ($audit->created_at ?? '—') }}</td>
                                    <td style="font-family:monospace;font-size:11px;font-weight:700;">{{ $audit->action }}</td>
                                    <td>{{ $audit->actor?->name ?? 'Bruker #'.$audit->actor_id }}</td>
                                    <td style="font-size:11px;">{{ class_basename($audit->entity_type) }} #{{ $audit->entity_id }}</td>
                                    <td style="font-size:11px;color:#64748b;" title="{{ $audit->reason_code }}">{{ $reasonText($audit->reason_code) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" style="padding:24px;text-align:center;color:#64748b;">Ingen revisjonsoppføringer.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
