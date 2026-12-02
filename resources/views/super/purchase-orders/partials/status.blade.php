@php
    [$class, $label] = match ($status) {
        'draft' => match ($approvalStatus ?? 'draft') {
            'pending' => ['bg-warning text-dark', 'purchasing_approval.status_pending'],
            'approved' => ['bg-success', 'purchasing_approval.status_approved'],
            'rejected' => ['bg-danger', 'purchasing_approval.status_rejected'],
            default => ['bg-secondary', 'ui.workflow.draft'],
        },
        'issued' => ['bg-primary', 'ui.workflow.issued'],
        'partially_received' => ['bg-info text-dark', 'ui.workflow.receive_partial'],
        'received' => ['bg-success', 'ui.workflow.received_complete'],
        'cancelled' => ['bg-danger', 'ui.common.cancelled'],
        default => ['bg-secondary', 'ui.workflow.draft'],
    };
@endphp
<span class="badge {{ $class }}">{{ __($label) }}</span>
