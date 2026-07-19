<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section heading="Program status">
            <p><strong>Observe-only source:</strong> {{ $resolved['source'] }}</p>
            <p class="text-sm text-gray-500">Phase 1 does not execute earning, redemption, referral, coupon, benefit, quote, order, or payment changes. New policies are draft/inactive until separately approved and activated by Owner.</p>
        </x-filament::section>

        @if($can_manage)
            <x-filament::section heading="{{ $editingPolicyId ? 'Edit draft policy' : 'Create draft policy' }}">
                <p class="mb-4 text-sm text-gray-500">Only your unsubmitted draft can be edited. Submitted, approved, active, and retired versions remain immutable.</p>
                <form wire:submit="{{ $editingPolicyId ? 'saveDraft' : 'createDraft' }}" class="space-y-6">
                    {{ $this->form }}
                    <textarea wire:model="reason" rows="2" class="w-full" placeholder="Mandatory reason for this action"></textarea>
                    <div class="flex gap-2">
                        <x-filament::button type="submit">{{ $editingPolicyId ? 'Save draft' : 'Create draft' }}</x-filament::button>
                        @if($editingPolicyId)
                            <x-filament::button type="button" color="gray" wire:click="cancelEdit">Cancel edit</x-filament::button>
                        @endif
                    </div>
                </form>
            </x-filament::section>
        @endif

        <x-filament::section heading="Policy lifecycle">
            @if($can_approve || $is_owner)
                <textarea wire:model="reason" rows="2" class="mb-3 w-full" placeholder="Mandatory reason for lifecycle action"></textarea>
            @endif
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr><th>Version</th><th>State</th><th>Created by</th><th>Effective from</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($policies as $policy)
                        <tr>
                            <td>v{{ $policy->version }}</td>
                            <td>{{ $policy->state }}</td>
                            <td>{{ $policy->creator?->name ?? '—' }}</td>
                            <td>{{ $policy->effective_from?->toDateTimeString() ?? '—' }}</td>
                            <td class="space-x-2">
                                @if($can_manage && $policy->state === 'draft' && $policy->created_by === auth()->id() && ! $policy->submitted_at)
                                    <x-filament::button size="sm" color="gray" wire:click="editDraft({{ $policy->id }})">Edit draft</x-filament::button>
                                    <x-filament::button size="sm" wire:click="submit({{ $policy->id }})">Submit</x-filament::button>
                                @endif
                                @if($can_approve && $policy->state === 'draft' && $policy->submitted_at && $policy->created_by !== auth()->id())
                                    <x-filament::button size="sm" wire:click="approve({{ $policy->id }})">Approve</x-filament::button>
                                @endif
                                @if($is_owner && $policy->state === 'approved')
                                    <x-filament::button size="sm" color="warning" wire:click="activate({{ $policy->id }})">Activate</x-filament::button>
                                @endif
                                @if($is_owner && $policy->state === 'active')
                                    <x-filament::button size="sm" color="danger" wire:click="retire({{ $policy->id }})">Retire</x-filament::button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No database policy exists. Legacy configuration remains the read-only fallback.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section heading="Legacy configuration (read-only provenance)">
            <pre class="text-xs">{{ json_encode($legacy, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </x-filament::section>
    </div>
</x-filament-panels::page>
