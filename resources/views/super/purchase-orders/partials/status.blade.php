@php
    [$class, $label] = match ($status) {
        'issued' => ['bg-primary', 'ui.workflow.issued'],
        'partially_received' => ['bg-info text-dark', 'ui.workflow.receive_partial'],
        'received' => ['bg-success', 'ui.workflow.received_complete'],
        'cancelled' => ['bg-danger', 'ui.common.cancelled'],
        default => ['bg-secondary', 'ui.workflow.draft'],
    };
@endphp
<span class="badge {{ $class }}">{{ __($label) }}</span>
