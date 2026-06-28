<x-filament-panels::page>
<x-admin-os.module-shell class="dc" label="Dispatch operations command workspace">
    <header class="dc-command">
        <div class="dc-brand">
            <span><i></i> Live operations dispatch</span>
            <h1>Dispatch Center</h1>
            <p>Prioritize orders, verify blockers and coordinate real workers from one operational surface.</p>
        </div>
        <nav class="dc-command-links" aria-label="Dispatch quick links">
            <x-admin-os.action-button :href="route('filament.admin.pages.live-operations-map')" tone="primary">Live map</x-admin-os.action-button>
            @can('admin.support.view')<x-admin-os.action-button :href="route('filament.admin.pages.support-center')">Support</x-admin-os.action-button>@endcan
            <x-admin-os.action-button :href="\App\Filament\Resources\Orders\OrderResource::getUrl('index')">Orders</x-admin-os.action-button>
            @can('admin.people.view')<x-admin-os.action-button :href="\App\Filament\Resources\WorkerProfiles\WorkerProfileResource::getUrl('index')">Workers</x-admin-os.action-button>@endcan
            <x-admin-os.action-button wire:click="$refresh">Refresh</x-admin-os.action-button>
        </nav>
    </header>

    <section class="dc-kpis" aria-label="Dispatch metrics">
        @foreach([
            ['waiting','Waiting dispatch','warning'], ['unassigned','Unassigned','danger'],
            ['active_assignments','Active assignments','success'], ['eligible_workers','Online eligible','cyan'],
            ['support_issues','Support issues','warning'], ['payment_not_ready','Payment readiness','danger'],
            ['orders_with_ping','Worker GPS signals','cyan'], ['completed_today','Completed today','success'],
            ['active_zones','Active zones','cyan'], ['stale_gps','Stale GPS','warning'],
        ] as [$key,$label,$tone])
            <article class="dc-kpi is-{{ $tone }}"><span>{{ $label }}</span><strong>{{ $metrics[$key] }}</strong><i></i></article>
        @endforeach
    </section>

    <div class="dc-grid">
        <section class="dc-panel dc-queue">
            <header><div><span>Dispatch queue</span><h2>{{ str($queueFilter)->replace('_', ' ')->title() }}</h2></div><strong>{{ $queue->count() }}</strong></header>
            <div class="dc-tabs" role="tablist" aria-label="Dispatch queues">
                @foreach(['waiting'=>'Waiting','unassigned'=>'Unassigned','assigned'=>'Assigned','active'=>'Active','risk'=>'Operational risk','payment'=>'Payment issues','support'=>'Support issues','completed'=>'Completed today'] as $key=>$label)
                    <button type="button" role="tab" wire:click="setQueueFilter('{{ $key }}')" class="{{ $queueFilter === $key ? 'is-active' : '' }}" aria-selected="{{ $queueFilter === $key ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="dc-queue-head"><span>Order / service</span><span>Signals</span><span>Updated</span></div>
            <div class="dc-queue-list">
                @forelse($queue as $order)
                    @php
                        $rowAssignment = $order->activeDispatchAssignment();
                        $rowSupport = $order->supportTickets->whereNotIn('status', ['resolved','closed']);
                        $rowPing = $order->workerLocationPings->first();
                    @endphp
                    <x-admin-os.queue-card wire:click="selectOrder({{ $order->id }})" class="dc-row" :selected="$selectedOrder?->is($order)">
                        <div class="dc-row-main">
                            <strong>{{ $order->order_number }}</strong>
                            <h3>{{ $order->scenario?->title ?? $order->service_scenario_key ?? 'Service scenario missing' }}</h3>
                            <p>{{ str($order->status->value)->replace('_',' ')->title() }} · {{ $rowAssignment?->assignedUser?->name ?? 'Unassigned' }}</p>
                        </div>
                        <div class="dc-row-signals">
                            @if($rowSupport->count())<b class="is-warning">{{ $rowSupport->count() }} support</b>@endif
                            <b class="{{ $rowPing ? 'is-good' : 'is-muted' }}">{{ $rowPing ? 'GPS received' : 'No GPS' }}</b>
                            <b class="{{ in_array($order->payment_status->value, ['pending','failed'], true) ? 'is-danger' : ($order->payment_status->value === 'reserved' ? 'is-good' : 'is-muted') }}">{{ str($order->payment_status->value)->replace('_',' ')->title() }}</b>
                        </div>
                        <div class="dc-row-time"><x-admin-os.status-badge :value="$order->status->value" /><time>{{ $order->updated_at?->diffForHumans() }}</time></div>
                    </x-admin-os.queue-card>
                @empty
                    <x-admin-os.empty-state title="No orders in this queue." body="Choose another operational queue or wait for a real order state change." />
                @endforelse
            </div>
        </section>

        <main class="dc-panel dc-order">
            @if($selectedOrder)
                <header class="dc-order-head">
                    <div>
                        <span>Selected operation</span>
                        <h2>{{ $selectedOrder->order_number }}</h2>
                        <p>{{ $selectedOrder->scenario?->title ?? $selectedOrder->service_scenario_key ?? 'Service scenario missing' }} · updated {{ $selectedOrder->updated_at?->diffForHumans() }}</p>
                    </div>
                    <div><x-admin-os.status-badge :value="$selectedOrder->status->value" /><x-admin-os.status-badge :value="$assignment?->status ?? 'unassigned'" /></div>
                </header>

                <div class="dc-actionbar">
                    <x-admin-os.action-button :href="\App\Filament\Resources\Orders\OrderResource::getUrl('view',['record'=>$selectedOrder])" tone="primary">Open order</x-admin-os.action-button>
                    <x-admin-os.action-button :href="route('filament.admin.pages.live-operations-map')">Live map</x-admin-os.action-button>
                    @can('admin.support.view')@if($latestSupportTicket)<x-admin-os.action-button :href="\App\Filament\Resources\SupportTickets\SupportTicketResource::getUrl('view',['record'=>$latestSupportTicket])">Open support</x-admin-os.action-button>@endif@endcan
                    @if($selectedOrder->customer_id === auth()->id())
                        <x-admin-os.action-button :href="route('account.orders.show',$selectedOrder)">Account order</x-admin-os.action-button>
                    @else
                        <button type="button" disabled title="{{ $selectedOrder->customer_id ? 'Customer account access is restricted to the linked owner.' : 'Customer ownership not linked.' }}">Account order unavailable</button>
                    @endif
                </div>

                @php
                    $factDeliveryAddress = $selectedOrder->metadata['delivery_address'] ?? null;
                    $factHasContact = filled($selectedOrder->customer_phone) || filled($selectedOrder->customer_email);
                    $factItemCount = $selectedOrder->items->count();
                    $factTotal = $selectedOrder->metadata['authorized_total'] ?? $selectedOrder->estimated_total;
                    $factProviderRef = $selectedPayment?->provider_reference;
                @endphp

                <section class="dc-facts" aria-label="Selected order facts">
                    <div><span>Customer owner</span><strong>{{ $selectedOrder->customer?->name ?? 'Ownership not linked' }}</strong></div>
                    <div><span>Assigned worker</span><strong>{{ $assignment?->assignedUser?->name ?? 'Unassigned' }}</strong></div>
                    <div><span>Dispatch ready</span><strong>{{ $selectedOrder->isDispatchReady() ? 'Ready' : 'Not marked ready' }}</strong></div>
                    <div><span>Latest quote</span><strong>{{ $selectedOrder->latestPriceQuote()?->status ? str($selectedOrder->latestPriceQuote()->status)->replace('_',' ')->title() : 'Quote missing' }}</strong></div>
                    <div><span>Payment</span><strong class="{{ $selectedOrder->payment_status->value === 'reserved' ? 'is-good' : (in_array($selectedOrder->payment_status->value, ['failed','refunded'], true) ? 'is-danger-text' : 'is-warning') }}">{{ $selectedOrder->payment_status->value === 'reserved' ? 'Payment reserved' : str($selectedOrder->payment_status->value)->replace('_',' ')->title() }}</strong></div>
                    <div><span>GPS</span><strong>{{ $latestPing ? $latestPing->captured_at?->diffForHumans() : 'No real GPS ping' }}</strong></div>
                    <div><span>Provider reference</span><strong class="{{ $factProviderRef ? 'is-good' : 'is-warning' }}">{{ $factProviderRef ? 'Present ('.\Illuminate\Support\Str::limit($factProviderRef, 14).')' : 'Missing' }}</strong></div>
                    <div><span>Contact (phone/email)</span><strong class="{{ $factHasContact ? 'is-good' : 'is-warning' }}">{{ $factHasContact ? 'On file' : 'Missing — guest checkout has no contact' }}</strong></div>
                    <div><span>Delivery address</span><strong class="{{ $factDeliveryAddress ? 'is-good' : 'is-warning' }}">{{ $factDeliveryAddress ? \Illuminate\Support\Str::limit($factDeliveryAddress, 40) : 'Missing' }}</strong></div>
                    <div><span>Items</span><strong>{{ $factItemCount }}</strong></div>
                    <div><span>Order total</span><strong>{{ $factTotal !== null ? number_format((float) $factTotal, 2).' '.($selectedOrder->currency ?? 'NOK') : 'Not calculated' }}</strong></div>
                </section>
                @if($assignment)
                    <section class="dc-active-state" aria-label="Already dispatched">
                        <span>Already dispatched</span>
                        <strong>{{ in_array($assignment->status, ['accepted'], true) ? 'Worker accepted and shopping is in progress' : 'Worker assigned — waiting for acceptance' }}</strong>
                        <p>Do not create another assignment. Monitor worker progress, proof and support signals.</p>
                    </section>
                @elseif($selectedOrder->status === \App\Enums\OrderStatus::InProgress)
                    <section class="dc-active-state" aria-label="Needs dispatcher review" style="background:linear-gradient(135deg,rgba(245,189,84,.14),rgba(56,217,255,.04))">
                        <span style="color:#f5bd54">Needs dispatcher review</span>
                        <strong>Order shows in progress with no active worker assignment</strong>
                        <p>This usually means a prior assignment was released by a dispatcher (see dispatch timeline below). It is not a payment or eligibility problem. Re-assign a worker below if delivery should continue, or escalate via support.</p>
                    </section>
                @elseif($dispatchBlocker)
                    <section class="dc-blocker" aria-label="Dispatch blocker">
                        <span>Dispatch blocked</span>
                        <strong>{{ $dispatchBlocker }}</strong>
                        <p>This is the real guard message from DispatchEngine — assignment and mark-ready will fail until this is resolved. Nothing here was bypassed or faked.</p>
                    </section>
                @endif

                <section class="dc-next">
                    <span>Recommended next action</span>
                    @if($assignment)
                        <strong>{{ in_array($assignment->status, ['accepted'], true) ? 'Monitor shopping progress and await receipt/proof.' : 'Wait for worker acceptance or contact worker/support.' }}</strong>
                    @elseif($selectedOrder->status === \App\Enums\OrderStatus::InProgress)
                        <strong>Review why the assignment was released, then re-assign a worker or escalate via support.</strong>
                    @elseif($dispatchBlocker)
                        <strong>Resolve the dispatch blocker above before assigning a worker.</strong>
                    @elseif(!$assignment && !$selectedOrder->isDispatchReady())
                        <strong>Mark the order dispatch-ready after operational review.</strong>
                    @elseif(!$assignment && $workerCandidates->where('eligible', true)->isEmpty())
                        <strong>No eligible worker. Resolve worker approval, presence or capability blockers.</strong>
                    @elseif(!$assignment)
                        <strong>Assign one eligible worker.</strong>
                    @elseif(!$latestPing)
                        <strong>Assigned worker must send a real GPS ping from the worker cockpit on mobile HTTPS.</strong>
                    @else
                        <strong>Monitor worker progress, support signals and real GPS telemetry.</strong>
                    @endif
                </section>

                <section class="dc-liveops" aria-label="Live map dispatch readiness">
                    <div>
                        <span>LiveOps Matrix</span>
                        <strong>{{ $mapReadiness['orders'] }} active order(s) · {{ $mapReadiness['orders_with_coordinates'] }} mappable · {{ $mapReadiness['orders_without_coordinates'] }} warning(s)</strong>
                        <p>{{ $mapReadiness['policy'] }}</p>
                    </div>
                    <div class="dc-liveops-grid">
                        <b><span>Linked customers</span>{{ $mapReadiness['linked_customers'] }}</b>
                        <b><span>Support issues</span>{{ $mapReadiness['support_issues'] }}</b>
                        <b><span>Failed/refunded only</span>{{ $mapReadiness['payment_issues'] }}</b>
                        <b><span>Stale GPS</span>{{ $metrics['stale_gps'] }}</b>
                    </div>
                    <a href="{{ route('filament.admin.pages.live-operations-map') }}">Open LiveOps Matrix</a>
                </section>

                <section class="dc-controls" aria-label="Dispatch actions">
                    <div>
                        <span>Dispatch readiness</span>
                        @if($assignment)
                            <button type="button" disabled title="Order is already dispatched. Do not mark ready or assign again.">Already dispatched</button>
                        @elseif($dispatchBlocker)
                            <button type="button" disabled title="{{ $dispatchBlocker }}">Mark ready unavailable</button>
                        @elseif(!$selectedOrder->isDispatchReady() && in_array($selectedOrder->status, [\App\Enums\OrderStatus::Submitted,\App\Enums\OrderStatus::Accepted], true))
                            <button type="button" wire:click="markReady({{ $selectedOrder->id }})">Mark ready for dispatch</button>
                        @else
                            <button type="button" disabled title="{{ $selectedOrder->isDispatchReady() ? 'Order is already dispatch-ready.' : 'Only submitted or accepted orders can be marked ready.' }}">Mark ready unavailable</button>
                        @endif
                    </div>
                    <div>
                        <span>Support control</span>
                        @can('admin.support.manage')
                            @if($openSupportTickets->isNotEmpty())
                                <button type="button" wire:confirm="An open support ticket exists. Create another ticket?" wire:click="createSupportTicket({{ $selectedOrder->id }}, true)">Create another support ticket</button>
                            @else
                                <button type="button" wire:click="createSupportTicket({{ $selectedOrder->id }})">Create support ticket</button>
                            @endif
                        @else
                            <button type="button" disabled title="Support management permission is required.">Support action unavailable</button>
                        @endcan
                    </div>
                    <div>
                        <span>Lifecycle status</span>
                        <button type="button" disabled title="Active delivery lifecycle transitions are owned by the assigned worker cockpit and validated workflow service.">Worker workflow owns status</button>
                    </div>
                </section>

                <form class="dc-note" wire:submit="addDispatchNote({{ $selectedOrder->id }})">
                    <label><span>Dispatch note</span><input wire:model="dispatchNote" type="text" placeholder="Record a real operational decision or blocker"></label>
                    <button type="submit">Add note</button>
                    @error('dispatchNote')<p>{{ $message }}</p>@enderror
                </form>

                <section class="dc-timeline">
                    <header><span>Dispatch timeline</span><strong>{{ $dispatchEvents->count() }} recent</strong></header>
                    <div>
                        @forelse($dispatchEvents as $event)
                            <article><i></i><div><strong>{{ str($event->event_type)->replace(['dispatch.','worker.','_'],['','',' '])->title() }}</strong><p>{{ $event->note ?: 'Operational event recorded.' }}</p></div><time>{{ $event->created_at?->diffForHumans() }}</time></article>
                        @empty
                            <x-admin-os.empty-state title="No dispatch events yet." body="Dispatch readiness, assignment and notes will appear here." />
                        @endforelse
                    </div>
                </section>
            @else
                <x-admin-os.empty-state title="No active order selected." body="Choose a real order from the dispatch queue." />
            @endif
        </main>

        <aside class="dc-context">
            <section class="dc-panel">
                <header><div><span>Worker eligibility</span><h2>Real candidates</h2></div><strong>{{ $workerCandidates->where('eligible', true)->count() }}</strong></header>
                @if($selectedOrder)
                    <div class="dc-workers">
                        @forelse($workerCandidates as $candidate)
                            <article class="{{ $candidate['eligible'] ? 'is-eligible' : '' }}">
                                <div><b>{{ str($candidate['profile']->display_name ?: $candidate['user']?->name ?: 'W')->substr(0,1)->upper() }}</b><span><strong>{{ $candidate['profile']->display_name ?: $candidate['user']?->name ?: 'Unlinked worker' }}</strong><small>{{ str($candidate['availability'])->title() }} · {{ $candidate['active_assignments'] }} active assignment(s)</small></span></div>
                                <p>{{ $candidate['reason'] }}</p>
                                <small>{{ $candidate['latest_ping'] ? 'Last GPS '.$candidate['latest_ping']->captured_at?->diffForHumans() : 'No real GPS ping' }}</small>
                                @if($candidate['active_assignment_list']->isNotEmpty())
                                    <div class="dc-active-jobs">
                                        @foreach($candidate['active_assignment_list'] as $active)
                                            <div class="dc-active-job-row {{ $active['is_stale'] ? 'is-stale' : '' }}">
                                                <div class="dc-active-job-meta">
                                                    <strong>#{{ $active['id'] }} · {{ $active['order']?->order_number ?? 'Unknown order' }}</strong>
                                                    <small>assignment: {{ str($active['status'])->title() }} · order: {{ str($active['order_status'])->replace('_',' ')->title() }} · {{ $active['assigned_at']?->diffForHumans() ?? 'unknown age' }}{{ $active['is_stale'] ? ' · STALE' : '' }}</small>
                                                    @if($active['order'])
                                                        <a href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $active['order']]) }}" target="_blank" rel="noopener">Open order</a>
                                                    @endif
                                                </div>
                                                <div class="dc-active-job-release">
                                                    <input type="text" wire:model="releaseReasons.{{ $active['id'] }}" placeholder="Stale test assignment cleanup — no delivery completion">
                                                    <button type="button" wire:confirm="Release assignment #{{ $active['id'] }} on {{ $active['order']?->order_number }}? This only cancels the assignment — no delivery, proof, capture, refund, or payout is recorded." wire:click="releaseAssignment({{ $active['id'] }})">Release</button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                @if(!$assignment && $candidate['eligible'] && $candidate['user'] && $dispatchBlocker)
                                    <button type="button" disabled title="{{ $dispatchBlocker }}">Assign blocked</button>
                                @elseif(!$assignment && $candidate['eligible'] && $candidate['user'])
                                    <button type="button" wire:click="assignWorker({{ $selectedOrder->id }}, {{ $candidate['user']->id }})">Assign worker</button>
                                @endif
                            </article>
                        @empty
                            <p class="dc-panel-empty">No real worker profiles exist.</p>
                        @endforelse
                    </div>
                @else <p class="dc-panel-empty">Select an order to evaluate real worker eligibility.</p>@endif
            </section>

            @if($selectedOrder && $assignment)
                <section class="dc-panel dc-unassign">
                    <header><div><span>Assignment control</span><h2>{{ $assignment->assignedUser?->name ?? 'Assigned worker' }}</h2></div></header>
                    <label><span>Required reason</span><input wire:model="unassignReason" type="text" placeholder="Reason for removing the worker"></label>
                    <button type="button" wire:confirm="Unassign this worker from the order?" wire:click="unassignWorker({{ $selectedOrder->id }})">Unassign worker</button>
                    @error('unassignReason')<p>{{ $message }}</p>@enderror
                </section>
            @endif

            <section class="dc-panel">
                <header><div><span>Operational blockers</span><h2>Readiness</h2></div></header>
                @if($selectedOrder)
                    <dl class="dc-readiness">
                        <div><dt>Support</dt><dd class="{{ $openSupportTickets->isEmpty() ? 'is-good' : 'is-warning' }}">{{ $openSupportTickets->count() }} open</dd></div>
                        <div><dt>Payment provider</dt><dd class="{{ $paymentProviderEnabled ? 'is-good' : 'is-warning' }}">{{ $paymentProviderEnabled ? 'Connected' : 'Not connected' }}</dd></div>
                        <div><dt>Quote</dt><dd class="{{ $selectedOrder->latestPriceQuote() ? 'is-good' : 'is-warning' }}">{{ $selectedOrder->latestPriceQuote()?->status ?? 'Missing' }}</dd></div>
                        <div><dt>GPS telemetry</dt><dd class="{{ $latestPing ? 'is-good' : 'is-warning' }}">{{ $latestPing ? 'Real ping received' : 'No real GPS ping' }}</dd></div>
                        <div><dt>Customer tracking</dt><dd class="{{ $customerTrackingEnabled ? 'is-good' : 'is-muted' }}">{{ $customerTrackingEnabled ? 'Enabled' : 'Disabled' }}</dd></div>
                        <div><dt>Order status actions</dt><dd class="is-muted">Worker lifecycle owns active delivery transitions</dd></div>
                    </dl>
                @else <p class="dc-panel-empty">Select an order to inspect blockers.</p>@endif
            </section>

            @if($latestSupportTicket)
                <section class="dc-panel">
                    <header><div><span>Support context</span><h2>{{ $latestSupportTicket->ticket_number }}</h2></div><x-admin-os.status-badge :value="$latestSupportTicket->priority" /></header>
                    <div class="dc-support"><strong>{{ $latestSupportTicket->subject }}</strong><p>{{ str($latestSupportTicket->status)->replace('_',' ')->title() }} · {{ $latestSupportTicket->assignee?->name ?? 'Unassigned' }}</p>@can('admin.support.view')<a href="{{ \App\Filament\Resources\SupportTickets\SupportTicketResource::getUrl('view',['record'=>$latestSupportTicket]) }}">Open support ticket</a>@else<p>Support view permission is required.</p>@endcan</div>
                </section>
            @endif
        </aside>
    </div>
</x-admin-os.module-shell>

<style>
/* === BiKuBe Dispatch Center — Production Design === */

.fi-page-header{display:none}

.dc {
  --c-bg:       #050d18;
  --c-surface:  #0a1628;
  --c-surface2: #0d1e34;
  --c-border:   rgba(56,145,210,.15);
  --c-border2:  rgba(56,145,210,.08);
  --c-text:     #e8f4ff;
  --c-muted:    #6b88a6;
  --c-muted2:   #4a6480;
  --c-green:    #28e296;
  --c-cyan:     #38d9ff;
  --c-amber:    #f5bd54;
  --c-red:      #ff5c6e;
  --radius:     10px;
  --radius-sm:  7px;
  --shadow:     0 4px 24px rgba(0,0,0,.35);
  display: grid;
  gap: .75rem;
  color: var(--c-text);
  font-size: 13px;
  line-height: 1.5;
  font-family: 'Inter', system-ui, sans-serif;
}

.dc-command {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 1.25rem;
  border: 1px solid var(--c-border);
  border-radius: var(--radius);
  background: linear-gradient(135deg, var(--c-surface), var(--c-surface2));
  box-shadow: var(--shadow);
}
.dc-brand span {
  display: flex;
  align-items: center;
  gap: .4rem;
  font-size: .68rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: .1em;
  color: var(--c-green);
  margin-bottom: .3rem;
}
.dc-brand span i {
  display: inline-block;
  width: 7px; height: 7px;
  border-radius: 50%;
  background: var(--c-green);
  box-shadow: 0 0 10px var(--c-green);
  animation: dc-pulse 2s ease-in-out infinite;
}
.dc-brand h1 { margin: 0; font-size: 1.5rem; font-weight: 900; letter-spacing: -.02em; }
.dc-brand p  { margin: .2rem 0 0; font-size: .78rem; color: var(--c-muted); }
.dc-command-links { display: flex; flex-wrap: wrap; gap: .4rem; }

.bkb-cc-action,
.dc-actionbar a, .dc-actionbar button,
.dc-controls button, .dc-note button,
.dc-unassign button, .dc-workers button,
.dc-active-job-release button, .dc-liveops a {
  display: inline-flex; align-items: center; justify-content: center;
  height: 34px; padding: 0 .9rem;
  border: 1px solid var(--c-border);
  border-radius: var(--radius-sm);
  background: rgba(13,30,52,.8);
  color: var(--c-text);
  font-size: .78rem; font-weight: 700;
  text-decoration: none; cursor: pointer; white-space: nowrap;
  transition: all .15s ease; font-family: inherit;
}
.bkb-cc-action:hover,
.dc-actionbar a:hover,
.dc-actionbar button:not(:disabled):hover,
.dc-controls button:not(:disabled):hover,
.dc-note button:hover,
.dc-workers article button:not(:disabled):hover,
.dc-liveops a:hover {
  border-color: rgba(40,226,150,.4);
  background: rgba(40,226,150,.1);
  color: var(--c-green);
  box-shadow: 0 4px 14px rgba(0,0,0,.3);
}
.bkb-cc-action.is-primary {
  background: linear-gradient(135deg, #0d9e74, #0a7a5a);
  border-color: rgba(40,226,150,.5); color: #fff;
  box-shadow: 0 4px 14px rgba(13,158,116,.3);
}
.bkb-cc-action.is-primary:hover { background: linear-gradient(135deg, #0fb882, #0d9e74); }
button:disabled, .dc button[disabled] { opacity: .35; cursor: not-allowed; pointer-events: none; }

.dc-kpis { display: grid; grid-template-columns: repeat(8, minmax(0,1fr)); gap: .6rem; }
.dc-kpi {
  position: relative; overflow: hidden;
  padding: 1rem 1.1rem; min-height: 96px;
  border: 1px solid var(--c-border); border-radius: var(--radius);
  background: linear-gradient(145deg, var(--c-surface), var(--c-surface2));
  box-shadow: var(--shadow);
  display: flex; flex-direction: column; justify-content: space-between;
}
.dc-kpi::before {
  content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px;
  background: var(--c-border); border-radius: var(--radius) var(--radius) 0 0;
}
.dc-kpi.is-danger::before  { background: var(--c-red);   box-shadow: 0 0 12px rgba(255,92,110,.4); }
.dc-kpi.is-warning::before { background: var(--c-amber); box-shadow: 0 0 12px rgba(245,189,84,.4); }
.dc-kpi.is-success::before { background: var(--c-green); box-shadow: 0 0 12px rgba(40,226,150,.4); }
.dc-kpi.is-cyan::before    { background: var(--c-cyan);  box-shadow: 0 0 12px rgba(56,217,255,.4); }
.dc-kpi span {
  font-size: .65rem; font-weight: 800; text-transform: uppercase;
  letter-spacing: .08em; color: var(--c-muted); display: block; margin-bottom: .4rem;
}
.dc-kpi strong { display: block; font-size: 2rem; font-weight: 900; line-height: 1; letter-spacing: -.03em; }
.dc-kpi.is-danger strong  { color: var(--c-red); }
.dc-kpi.is-warning strong { color: var(--c-amber); }
.dc-kpi.is-success strong { color: var(--c-green); }
.dc-kpi.is-cyan strong    { color: var(--c-cyan); }
.dc-kpi i { display: none; }

.dc-grid {
  display: grid;
  grid-template-columns: minmax(260px,.95fr) minmax(380px,1.5fr) minmax(220px,.7fr);
  gap: .65rem; align-items: start;
}
.dc-panel {
  border: 1px solid var(--c-border); border-radius: var(--radius);
  background: var(--c-surface); overflow: hidden; box-shadow: var(--shadow);
}
.dc-panel > header {
  display: flex; align-items: center; justify-content: space-between;
  gap: .75rem; padding: .85rem 1rem;
  border-bottom: 1px solid var(--c-border);
  background: linear-gradient(135deg, rgba(13,30,52,.9), rgba(5,18,34,.9));
}
.dc-panel > header span,
.dc-brand span,
.dc-panel > header > div > span {
  display: block; font-size: .62rem; font-weight: 800;
  text-transform: uppercase; letter-spacing: .1em; color: var(--c-green); margin-bottom: .2rem;
}
.dc-panel > header h2 { margin: 0; font-size: 1rem; font-weight: 800; }
.dc-panel > header > strong { font-size: 1.5rem; font-weight: 900; color: var(--c-green); }

.dc-tabs {
  display: flex; flex-wrap: wrap; gap: .25rem;
  padding: .6rem .75rem; border-bottom: 1px solid var(--c-border);
  background: rgba(5,13,24,.5);
}
.dc-tabs button {
  appearance: none; border: 1px solid var(--c-border); border-radius: 5px;
  padding: .32rem .65rem; background: transparent; color: var(--c-muted);
  font-size: .72rem; font-weight: 700; cursor: pointer; transition: all .15s; font-family: inherit;
}
.dc-tabs button:hover { color: var(--c-text); border-color: rgba(56,217,255,.25); }
.dc-tabs button.is-active {
  border-color: rgba(40,226,150,.4); background: rgba(40,226,150,.12); color: var(--c-green);
}

.dc-queue-head, .dc-row { display: grid; grid-template-columns: 1fr 6.5rem 5.5rem; gap: .5rem; }
.dc-queue-head {
  border-bottom: 1px solid var(--c-border); padding: .5rem 1rem;
  color: var(--c-muted2); font-size: .62rem; font-weight: 900;
  text-transform: uppercase; letter-spacing: .08em;
}
.dc-queue-list {
  max-height: 68vh; overflow-y: auto;
  scrollbar-width: thin; scrollbar-color: rgba(40,226,150,.2) transparent;
}
.dc-row {
  position: relative; width: 100%; border-bottom: 1px solid var(--c-border2);
  padding: .75rem 1rem; color: inherit; text-align: left;
  transition: background .15s; cursor: pointer; font-family: inherit; background: transparent; font-size: 13px;
}
.dc-row::before {
  content: ''; position: absolute; top: 0; bottom: 0; left: 0; width: 3px;
  background: transparent; border-radius: 0 2px 2px 0; transition: background .15s, box-shadow .15s;
}
.dc-row:hover { background: rgba(40,226,150,.05); }
.dc-row:hover::before, .dc-row.is-selected::before {
  background: var(--c-green); box-shadow: 0 0 10px rgba(40,226,150,.5);
}
.dc-row.is-selected { background: rgba(40,226,150,.08); }
.dc-row-main strong { display: block; font-size: .82rem; font-weight: 800; }
.dc-row-main h3    { margin: .2rem 0 0; font-size: .78rem; font-weight: 600; }
.dc-row-main p     { margin: .2rem 0 0; color: var(--c-muted); font-size: .72rem; }
.dc-row-signals { display: grid; align-content: center; gap: .2rem; }
.dc-row-time    { display: grid; align-content: center; gap: .2rem; text-align: right; }
.dc-row-time time { color: var(--c-muted); font-size: .68rem; }
.dc-row-signals b           { font-size: .67rem; color: var(--c-muted); font-weight: 600; }
.dc-row-signals b.is-good   { color: var(--c-green); }
.dc-row-signals b.is-warning{ color: var(--c-amber); }
.dc-row-signals b.is-danger { color: var(--c-red); }

.dc-order { display: grid; }
.dc-order-head {
  display: flex; justify-content: space-between; align-items: flex-start;
  gap: .75rem; padding: .85rem 1rem; border-bottom: 1px solid var(--c-border);
  background: linear-gradient(135deg, rgba(13,30,52,.9), rgba(5,18,34,.9));
}
.dc-order-head > div:first-child span {
  display: block; font-size: .62rem; font-weight: 800;
  text-transform: uppercase; letter-spacing: .1em; color: var(--c-green); margin-bottom: .2rem;
}
.dc-order-head h2 { margin: 0; font-size: 1.1rem; font-weight: 900; }
.dc-order-head p  { margin: .2rem 0 0; color: var(--c-muted); font-size: .75rem; }
.dc-order-head > div:last-child { display: flex; gap: .4rem; align-items: center; }

.dc-actionbar {
  display: flex; flex-wrap: wrap; gap: .4rem; padding: .65rem 1rem;
  border-bottom: 1px solid var(--c-border); background: rgba(5,13,24,.4);
}
.dc-actionbar button:disabled, .dc-controls button:disabled { cursor: not-allowed; opacity: .35; }

.dc-facts { display: grid; grid-template-columns: repeat(3,1fr); border-bottom: 1px solid var(--c-border); }
.dc-facts > div {
  padding: .7rem .9rem;
  border-right: 1px solid var(--c-border2); border-bottom: 1px solid var(--c-border2);
}
.dc-facts span {
  display: block; font-size: .62rem; font-weight: 800; text-transform: uppercase;
  letter-spacing: .07em; color: var(--c-muted); margin-bottom: .25rem;
}
.dc-facts strong { display: block; font-size: .82rem; font-weight: 700; }
.dc-facts strong.is-good         { color: var(--c-green); }
.dc-facts strong.is-warning       { color: var(--c-amber); }
.dc-facts strong.is-danger-text   { color: var(--c-red); }

.dc-active-state {
  padding: .85rem 1rem; border-bottom: 1px solid var(--c-border);
  background: linear-gradient(135deg, rgba(40,226,150,.1), rgba(56,217,255,.04));
  border-left: 3px solid var(--c-green);
}
.dc-active-state span {
  display: block; font-size: .62rem; font-weight: 800; text-transform: uppercase;
  letter-spacing: .1em; color: var(--c-green); margin-bottom: .3rem;
}
.dc-active-state strong { display: block; font-size: .88rem; font-weight: 800; color: #dcfff0; margin-bottom: .3rem; }
.dc-active-state p { color: var(--c-muted); font-size: .78rem; margin: 0; }

.dc-blocker {
  padding: .85rem 1rem; border-bottom: 1px solid var(--c-border);
  background: rgba(255,92,110,.07); border-left: 3px solid var(--c-red);
}
.dc-blocker span { display: block; font-size: .62rem; font-weight: 800; text-transform: uppercase; color: var(--c-red); margin-bottom: .3rem; }
.dc-blocker strong { display: block; font-size: .85rem; color: #ffd9dc; margin-bottom: .3rem; }
.dc-blocker p { color: var(--c-muted); font-size: .75rem; margin: 0; }

.dc-next {
  padding: .85rem 1rem; border-bottom: 1px solid var(--c-border);
  background: rgba(245,189,84,.06); border-left: 3px solid var(--c-amber);
}
.dc-next span {
  display: block; font-size: .62rem; font-weight: 800; text-transform: uppercase;
  letter-spacing: .1em; color: var(--c-amber); margin-bottom: .3rem;
}
.dc-next strong { display: block; font-size: .85rem; margin: 0; }

.dc-controls { display: grid; grid-template-columns: repeat(3,1fr); border-bottom: 1px solid var(--c-border); }
.dc-controls > div { display: grid; gap: .35rem; padding: .75rem 1rem; border-right: 1px solid var(--c-border2); }
.dc-controls > div:last-child { border-right: none; }
.dc-controls span, .dc-next span, .dc-note span, .dc-unassign label span {
  font-size: .65rem; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; color: var(--c-muted);
}

.dc-note {
  display: grid; grid-template-columns: 1fr auto; gap: .5rem; align-items: end;
  padding: .75rem 1rem; border-bottom: 1px solid var(--c-border); background: rgba(5,13,24,.3);
}
.dc-note label { display: grid; gap: .25rem; }
.dc-note input, .dc-unassign input, .dc-active-job-release input {
  border: 1px solid var(--c-border); border-radius: var(--radius-sm);
  padding: .5rem .75rem; background: rgba(2,10,22,.8); color: var(--c-text);
  font-size: .82rem; font-family: inherit; outline: none; transition: border-color .15s; width: 100%;
}
.dc-note input:focus, .dc-unassign input:focus, .dc-active-job-release input:focus {
  border-color: var(--c-green); box-shadow: 0 0 0 3px rgba(40,226,150,.1);
}
.dc-note p, .dc-unassign p { color: var(--c-red); font-size: .72rem; grid-column: 1/-1; }

.dc-timeline > header {
  display: flex; justify-content: space-between; align-items: center;
  padding: .7rem 1rem; border-bottom: 1px solid var(--c-border);
  font-size: .65rem; font-weight: 800; text-transform: uppercase;
  letter-spacing: .08em; color: var(--c-muted);
}
.dc-timeline > header strong { color: var(--c-cyan); }
.dc-timeline > div {
  max-height: 240px; overflow-y: auto; padding: .35rem .75rem .5rem;
  scrollbar-width: thin; scrollbar-color: rgba(56,217,255,.15) transparent;
}
.dc-timeline article {
  display: grid; grid-template-columns: 3px 1fr auto; gap: .65rem;
  padding: .65rem 0; border-top: 1px solid var(--c-border2); align-items: start;
}
.dc-timeline article i { width: 3px; min-height: 36px; border-radius: 4px; background: var(--c-green); opacity: .6; }
.dc-timeline article strong { font-size: .82rem; font-weight: 700; }
.dc-timeline article p    { margin: .2rem 0 0; color: var(--c-muted); font-size: .72rem; }
.dc-timeline article time { color: var(--c-muted); font-size: .68rem; white-space: nowrap; }

.dc-liveops {
  display: grid; grid-template-columns: 1fr auto auto; align-items: center;
  gap: .75rem; padding: .75rem 1rem; border-bottom: 1px solid var(--c-border);
  background: rgba(56,217,255,.04); animation: dc-live 4s ease-in-out infinite;
}
.dc-liveops span { display: block; font-size: .62rem; font-weight: 800; text-transform: uppercase; letter-spacing: .1em; color: var(--c-cyan); margin-bottom: .2rem; }
.dc-liveops strong { font-size: .82rem; font-weight: 700; }
.dc-liveops p { margin: .2rem 0 0; color: var(--c-muted); font-size: .72rem; }
.dc-liveops-grid { display: grid; grid-template-columns: repeat(2,1fr); gap: .3rem; }
.dc-liveops-grid b {
  display: block; border: 1px solid var(--c-border2); border-radius: 6px;
  padding: .4rem .55rem; background: rgba(4,14,28,.6); font-size: .82rem; font-weight: 800;
}
.dc-liveops-grid b span { display: block; font-size: .58rem; font-weight: 700; text-transform: uppercase; color: var(--c-muted); margin-bottom: .15rem; }

.dc-context { display: grid; gap: .65rem; }
.dc-workers {
  display: grid; gap: 0; max-height: 340px; overflow-y: auto;
  scrollbar-width: thin; scrollbar-color: rgba(40,226,150,.15) transparent;
}
.dc-workers article { display: grid; gap: .4rem; border-bottom: 1px solid var(--c-border2); padding: .85rem 1rem; }
.dc-workers article > div { display: flex; align-items: center; gap: .55rem; }
.dc-workers b {
  display: grid; width: 34px; height: 34px; place-items: center;
  border-radius: 50%; background: var(--c-surface2); border: 1px solid var(--c-border);
  font-size: .85rem; font-weight: 900; flex-shrink: 0;
}
.dc-workers article.is-eligible b {
  background: linear-gradient(135deg, #0d7a54, #095e40);
  border-color: rgba(40,226,150,.4); color: #aff0d4;
}
.dc-workers span        { display: grid; }
.dc-workers span strong { font-size: .85rem; font-weight: 800; }
.dc-workers span small  { font-size: .72rem; color: var(--c-muted); }
.dc-workers p           { color: var(--c-muted); font-size: .75rem; margin: 0; }
.dc-workers small       { color: var(--c-muted); font-size: .7rem; }
.dc-workers article button { height: 30px; padding: 0 .65rem; font-size: .72rem; width: 100%; }

.dc-active-jobs {
  display: grid; gap: .4rem; padding: .55rem .65rem;
  border: 1px solid rgba(245,189,84,.2); border-radius: 7px; background: rgba(245,189,84,.04);
}
.dc-active-job-row { display: grid; gap: .3rem; border-bottom: 1px solid var(--c-border2); padding-bottom: .4rem; }
.dc-active-job-row:last-child { border-bottom: none; padding-bottom: 0; }
.dc-active-job-row.is-stale { background: rgba(255,92,110,.05); border-radius: 5px; padding: .35rem; }
.dc-active-job-meta strong { font-size: .78rem; font-weight: 800; }
.dc-active-job-meta small  { display: block; font-size: .68rem; color: var(--c-muted); margin-top: .1rem; }
.dc-active-job-meta a { display: inline-block; margin-top: .15rem; color: var(--c-cyan); font-size: .7rem; font-weight: 700; }
.dc-active-job-release { display: flex; gap: .3rem; }
.dc-active-job-release button {
  height: 30px; padding: 0 .65rem;
  background: rgba(255,92,110,.1); border-color: rgba(255,92,110,.3); color: #ffd9dc;
  font-size: .72rem; white-space: nowrap;
}
.dc-active-job-release button:hover { background: rgba(255,92,110,.2); }

.dc-unassign { padding-bottom: .75rem; }
.dc-unassign label           { display: grid; gap: .25rem; margin: .75rem 1rem 0; }
.dc-unassign > button, .dc-unassign > p { margin: .5rem 1rem 0; }
.dc-unassign > button { display: flex; width: calc(100% - 2rem); }

.dc-readiness { display: grid; gap: 0; padding: .6rem .75rem; }
.dc-readiness > div {
  display: flex; justify-content: space-between; align-items: center;
  gap: .5rem; padding: .5rem 0; border-bottom: 1px solid var(--c-border2);
}
.dc-readiness > div:last-child { border-bottom: none; }
.dc-readiness dt { font-size: .78rem; color: var(--c-muted); }
.dc-readiness dd { font-size: .78rem; font-weight: 700; text-align: right; max-width: 58%; }
.dc-readiness dd.is-good    { color: var(--c-green); }
.dc-readiness dd.is-warning { color: var(--c-amber); }
.dc-readiness dd.is-muted   { color: var(--c-muted); }

.dc-support { padding: .75rem 1rem; }
.dc-support strong { font-size: .88rem; font-weight: 800; }
.dc-support p { margin: .25rem 0 0; color: var(--c-muted); font-size: .75rem; }
.dc-support a {
  display: inline-flex; align-items: center; height: 32px; margin-top: .5rem;
  border: 1px solid var(--c-border); border-radius: 6px; padding: 0 .7rem;
  color: var(--c-text); font-size: .75rem; font-weight: 700; text-decoration: none; transition: all .15s;
}
.dc-support a:hover { border-color: rgba(40,226,150,.4); color: var(--c-green); }

.dc-panel-empty { padding: 1rem; color: var(--c-muted); font-size: .8rem; }
.bkb-cc-empty { padding: 2rem 1rem; text-align: center; }
.bkb-cc-empty p { color: var(--c-muted); font-size: .82rem; }
.bkb-cc-badge {
  display: inline-flex; border: 1px solid var(--c-border); border-radius: 999px;
  padding: .18rem .5rem; color: var(--c-muted); font-size: .62rem; font-weight: 800; text-transform: uppercase;
}
.bkb-cc-badge.is-urgent, .bkb-cc-badge.is-escalated {
  border-color: rgba(255,92,110,.4); color: var(--c-red); background: rgba(255,92,110,.08);
}

@keyframes dc-pulse { 0%,100%{opacity:.7;transform:scale(.9)} 50%{opacity:1;transform:scale(1.1)} }
@keyframes dc-live  { 50%{border-color:rgba(56,217,255,.25);box-shadow:inset 0 0 20px rgba(56,217,255,.03)} }

@media(prefers-reduced-motion:reduce){.dc *,.dc *::before,.dc *::after{animation:none!important;transition:none!important}}
@media(max-width:1600px){.dc-kpis{grid-template-columns:repeat(5,1fr)}}
@media(max-width:1300px){
  .dc-kpis{grid-template-columns:repeat(4,1fr)}
  .dc-grid{grid-template-columns:minmax(240px,.9fr) minmax(340px,1.4fr)}
  .dc-context{grid-column:1/-1;grid-template-columns:repeat(3,1fr)}
}
@media(max-width:900px){
  .dc-command{flex-direction:column;align-items:flex-start}
  .dc-grid,.dc-context{grid-template-columns:1fr}
  .dc-kpis{grid-template-columns:repeat(2,1fr)}
  .dc-queue-list,.dc-timeline>div,.dc-workers{max-height:none}
  .dc-liveops{grid-template-columns:1fr}
}
@media(max-width:600px){
  .dc-kpis,.dc-facts,.dc-controls{grid-template-columns:1fr}
  .dc-row,.dc-queue-head{grid-template-columns:1fr auto}
  .dc-row-signals,.dc-queue-head span:nth-child(2){display:none}
  .dc-note{grid-template-columns:1fr}
}
@media(min-width:601px){.dc-controls{grid-template-columns:repeat(3,1fr)}}
</style>
</x-filament-panels::page>