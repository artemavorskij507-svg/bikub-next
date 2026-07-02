<nav class="cjx-strip" aria-label="Current job progress">
  @if($groceryStepper ?? null)
    @foreach($groceryStepper as $step)
      <span class="cjx-step {{ $step['complete'] ? 'is-done' : ($step['current'] ? 'is-current' : 'is-locked') }}">{{ $step['complete'] ? '✓' : ($step['current'] ? '●' : '○') }} {{ $step['label'] }}</span>
    @endforeach
  @else
    @foreach($executionState['steps'] as $step)
      @continue(($step['key'] ?? null) === 'reject' && $order->activeDispatchAssignment()?->status !== 'assigned')
      @php $state = $step['complete'] ? 'is-done' : ($step['available'] ? 'is-current' : 'is-locked'); @endphp
      <span class="cjx-step {{ $state }}">{{ $step['complete'] ? '✓' : ($step['available'] ? '●' : '○') }} {{ $step['label'] }}</span>
    @endforeach
  @endif
</nav>
