@php
    $snapshot = $this->getBusinessSnapshot();
    $pipeline = $this->getOrderPipeline();
    $command = $this->getCommandCenter();
    $corridor = $this->getDeliveryCorridor();
    $actions = $this->getBusinessCorridorActions();
    $readiness = $this->getLaunchReadiness();
@endphp

<x-filament-panels::page>
    <style>
        .bkb-admin-shell{display:grid;gap:1rem}.bkb-cc{position:relative;overflow:hidden;border:1px solid rgba(57,204,255,.18);border-radius:28px;background:linear-gradient(135deg,rgba(3,13,24,.96),rgba(7,26,43,.88));box-shadow:0 24px 90px rgba(0,0,0,.35),inset 0 1px 0 rgba(255,255,255,.05)}.bkb-cc:before{content:'';position:absolute;inset:-35% -15% auto;height:22rem;background:radial-gradient(circle at 18% 20%,rgba(200,255,0,.16),transparent 18rem),radial-gradient(circle at 75% 10%,rgba(57,204,255,.18),transparent 18rem);filter:blur(10px);pointer-events:none}.bkb-cc>*{position:relative}.bkb-cc-head{display:flex;justify-content:space-between;gap:1rem;align-items:flex-start;padding:1.15rem 1.25rem .75rem}.bkb-cc-kicker{margin:0 0 .35rem;color:#c8ff00;font-size:.68rem;font-weight:900;letter-spacing:.14em;text-transform:uppercase}.bkb-cc h1{margin:0;color:#f7fbff;font-size:clamp(1.55rem,3vw,2.65rem);line-height:1;font-weight:950;letter-spacing:-.055em}.bkb-cc-sub{margin:.5rem 0 0;max-width:56rem;color:#9db4c8;font-size:.9rem}.bkb-cc-status{display:inline-flex;align-items:center;gap:.5rem;border:1px solid rgba(200,255,0,.22);border-radius:999px;background:rgba(200,255,0,.08);color:#eaffaa;font-size:.72rem;font-weight:900;letter-spacing:.08em;text-transform:uppercase;padding:.48rem .75rem;white-space:nowrap}.bkb-cc-status i{width:.55rem;height:.55rem;border-radius:50%;background:#c8ff00;box-shadow:0 0 22px rgba(200,255,0,.5)}.bkb-cc-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:.6rem;padding:0 1.25rem 1rem}.bkb-cc-card{min-height:112px;border:1px solid rgba(255,255,255,.09);border-radius:20px;background:rgba(255,255,255,.045);padding:.85rem;display:flex;flex-direction:column;justify-content:space-between}.bkb-cc-card span{color:#8ea7bd;font-size:.66rem;font-weight:950;text-transform:uppercase;letter-spacing:.1em}.bkb-cc-card strong{color:#f5fbff;font-size:clamp(1.55rem,2.7vw,2.35rem);line-height:.95;font-variant-numeric:tabular-nums}.bkb-cc-card p{margin:0;color:#94aabe;font-size:.74rem;line-height:1.35}.bkb-cc-card.is-hot{border-color:rgba(255,190,60,.28);background:linear-gradient(180deg,rgba(255,190,60,.10),rgba(255,255,255,.035))}.bkb-cc-card.is-finance{border-color:rgba(200,255,0,.22)}.bkb-cc-actions{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:.75rem;padding:0 1.25rem 1.25rem}.bkb-cc-action-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}.bkb-cc-action{display:block;border:1px solid rgba(255,255,255,.08);border-radius:17px;background:rgba(1,8,16,.32);padding:.82rem;text-decoration:none;transition:.16s ease}.bkb-cc-action:hover{transform:translateY(-1px);border-color:rgba(200,255,0,.26);background:rgba(200,255,0,.055)}.bkb-cc-action span{display:block;color:#c8ff00;font-size:.62rem;font-weight:900;letter-spacing:.1em;text-transform:uppercase}.bkb-cc-action strong{display:block;margin:.18rem 0;color:#f7fbff;font-size:.9rem}.bkb-cc-action p{margin:0;color:#8da5ba;font-size:.73rem;line-height:1.35}.bkb-cc-policy{border:1px solid rgba(57,204,255,.15);border-radius:20px;background:rgba(57,204,255,.055);padding:.9rem}.bkb-cc-policy b{display:block;color:#f7fbff;margin-bottom:.45rem}.bkb-cc-policy ul{margin:0;padding-left:1rem;color:#9fb7cc;font-size:.74rem;line-height:1.55}.bkb-command-links{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem}.bkb-command-link{border:1px solid rgba(255,255,255,.08);border-radius:18px;background:rgba(255,255,255,.04);padding:1rem;text-decoration:none}.bkb-command-link span{color:#8ea7bd;font-size:.66rem;text-transform:uppercase;letter-spacing:.1em;font-weight:900}.bkb-command-link strong{display:block;color:#f7fbff;margin:.25rem 0}.bkb-command-link p{color:#9db4c8;font-size:.78rem;line-height:1.4;margin:0}.bkb-section-heading{display:flex;justify-content:space-between;align-items:end;margin:.3rem 0 .75rem}.bkb-section-heading h2{margin:0;color:#f7fbff;font-size:1.1rem}.bkb-section-heading p{margin:0;color:#8ea7bd;font-size:.72rem;text-transform:uppercase;letter-spacing:.1em;font-weight:900}.bkb-os-section-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem}.bkb-os-command-panel,.bkb-table-wrap{border:1px solid rgba(255,255,255,.08);border-radius:22px;background:rgba(7,18,31,.72);padding:1rem}.bkb-os-pipeline{display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem}.bkb-os-pipeline div{border:1px solid rgba(255,255,255,.08);border-radius:16px;padding:.8rem;background:rgba(255,255,255,.035)}.bkb-os-pipeline span{display:block;color:#8ea7bd;font-size:.68rem}.bkb-os-pipeline strong{color:#f7fbff;font-size:1.35rem}.bkb-delivery-corridor{display:grid;gap:.5rem;max-height:430px;overflow:auto}.bkb-delivery-corridor>div{border:1px solid rgba(255,255,255,.08);border-radius:15px;padding:.75rem;background:rgba(255,255,255,.035)}.bkb-delivery-corridor span{color:#8ea7bd;font-size:.65rem;text-transform:uppercase}.bkb-delivery-corridor strong{display:block;color:#f7fbff}.bkb-delivery-corridor p{margin:.25rem 0;color:#9db4c8;font-size:.74rem}.bkb-delivery-corridor a{color:#c8ff00;font-weight:800;font-size:.74rem}.bkb-ops-table{width:100%;border-collapse:collapse}.bkb-ops-table th,.bkb-ops-table td{padding:.72rem;border-bottom:1px solid rgba(255,255,255,.08);text-align:left;color:#dbe7f2}.bkb-ops-table th{color:#8ea7bd;font-size:.72rem;text-transform:uppercase}.bkb-status-chip{border-radius:999px;background:rgba(200,255,0,.08);border:1px solid rgba(200,255,0,.18);padding:.2rem .5rem;color:#dfff8a;font-size:.72rem;font-weight:800}@media(max-width:1200px){.bkb-cc-grid{grid-template-columns:repeat(3,1fr)}.bkb-cc-actions{grid-template-columns:1fr}.bkb-command-links{grid-template-columns:repeat(2,1fr)}.bkb-os-section-grid{grid-template-columns:1fr}}@media(max-width:700px){.bkb-cc-head{display:grid}.bkb-cc-grid,.bkb-cc-action-list,.bkb-command-links{grid-template-columns:1fr}.bkb-os-pipeline{grid-template-columns:repeat(2,1fr)}}
    </style>

    <main class="bkb-admin-shell" aria-labelledby="bkb-command-title">
        <section class="bkb-cc" aria-label="Admin OS Command Center">
            <div class="bkb-cc-head">
                <div>
                    <p class="bkb-cc-kicker">BiKuBe OS · Launch Command</p>
                    <h1 id="bkb-command-title">Admin Command Center</h1>
                    <p class="bkb-cc-sub">One operational surface for Narvik/Ballangen launch: dispatch, active work, worker readiness, finance readiness and support blockers. Real counts only — no fake GPS, no fake demand, no fake payment state.</p>
                </div>
                <div class="bkb-cc-status"><i></i> Today’s ops status</div>
            </div>

            <div class="bkb-cc-grid" aria-label="Critical operations KPIs">
                <article class="bkb-cc-card is-hot"><span>Waiting dispatch</span><strong>{{ $command['waitingDispatch'] }}</strong><p>Submitted orders needing dispatcher action.</p></article>
                <article class="bkb-cc-card"><span>Active orders</span><strong>{{ $command['activeOrders'] }}</strong><p>Accepted or in progress right now.</p></article>
                <article class="bkb-cc-card"><span>Active workers</span><strong>{{ $command['activeWorkers'] }}</strong><p>Online / available worker signals.</p></article>
                <article class="bkb-cc-card is-finance"><span>Reserved payments</span><strong>{{ $command['reservedPayments'] }}</strong><p>Payment readiness. Capture remains manual.</p></article>
                <article class="bkb-cc-card"><span>Support issues</span><strong>{{ $command['supportIssues'] }}</strong><p>Open tickets needing triage.</p></article>
                <article class="bkb-cc-card is-hot"><span>Critical exceptions</span><strong>{{ $command['criticalExceptions'] }}</strong><p>Support-linked orders or failed/refunded payments.</p></article>
            </div>

            <div class="bkb-cc-actions">
                <div class="bkb-cc-action-list" aria-label="Recommended next admin actions">
                    @forelse ($command['recommendedActions'] as $action)
                        <a class="bkb-cc-action" href="{{ $action['url'] }}">
                            <span>Next action</span>
                            <strong>{{ $action['label'] }}</strong>
                            <p>{{ $action['description'] }}</p>
                        </a>
                    @empty
                        <div class="bkb-cc-action"><span>Next action</span><strong>No urgent actions</strong><p>The command layer has no critical operational action right now.</p></div>
                    @endforelse
                </div>
                <aside class="bkb-cc-policy">
                    <b>Launch safety policy</b>
                    <ul>
                        <li>No automatic capture/refund/payout/settlement from dashboard.</li>
                        <li>Live map links show real stored coordinates/GPS only.</li>
                        <li>Payment readiness is separate from payment incidents.</li>
                        <li>Use Dispatch Center, Finance Control and Support Center for action.</li>
                    </ul>
                </aside>
            </div>
        </section>

        <section>
            <div class="bkb-section-heading"><div><p>Operating surfaces</p><h2>Fast routes into the OS</h2></div></div>
            <div class="bkb-command-links">
                @foreach ($actions as $action)
                    <a class="bkb-command-link" href="{{ $action['url'] }}">
                        <span>Open</span>
                        <strong>{{ $action['label'] }}</strong>
                        <p>{{ $action['description'] }}</p>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="bkb-os-section-grid">
            <article class="bkb-os-command-panel">
                <div class="bkb-section-heading"><div><p>Order pipeline</p><h2>Request → completion</h2></div></div>
                <div class="bkb-os-pipeline" aria-label="Order pipeline">
                    @foreach ([
                        'created' => 'Created',
                        'waiting_dispatch' => 'Waiting dispatch',
                        'assigned' => 'Assigned',
                        'in_progress' => 'In progress',
                        'completed' => 'Completed',
                        'blocked' => 'Blocked',
                    ] as $key => $label)
                        <div class="is-{{ $key }}"><span>{{ $label }}</span><strong>{{ $pipeline[$key] }}</strong></div>
                    @endforeach
                </div>
            </article>

            <article class="bkb-os-command-panel">
                <div class="bkb-section-heading"><div><p>Delivery vertical</p><h2>Real launch corridor</h2></div></div>
                <div class="bkb-delivery-corridor" aria-label="Delivery business corridor">
                    @foreach ($corridor as $step)
                        <div class="is-{{ $step['tone'] }}">
                            <span>Step {{ $loop->iteration }}</span>
                            <strong>{{ $step['step'] }}</strong>
                            <p>{{ $step['blocker'] }}</p>
                            @if ($step['url'])<a href="{{ $step['url'] }}">{{ $step['action'] }}</a>@endif
                        </div>
                    @endforeach
                </div>
            </article>
        </section>

        <section class="bkb-table-wrap bkb-readiness-table">
            <h2>Launch readiness by business area</h2>
            <table class="bkb-ops-table">
                <thead><tr><th>Area</th><th>Status</th><th>Business meaning</th><th>Next action</th></tr></thead>
                <tbody>
                    @foreach ($readiness as $row)
                        <tr>
                            <td>{{ $row['area'] }}</td>
                            <td><span class="bkb-status-chip">{{ $row['status'] }}</span></td>
                            <td>{{ $row['meaning'] }}</td>
                            <td>@if ($row['url'])<a href="{{ $row['url'] }}">{{ $row['action'] }}</a>@else{{ $row['action'] }}@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </main>
</x-filament-panels::page>
