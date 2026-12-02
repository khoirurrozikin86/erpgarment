<?php

namespace App\Domain\Purchasing\Actions;

use App\Domain\Audit\Services\AuditLogService;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewPurchaseOrderAction
{
    public function __construct(private AuditLogService $audit) {}

    public function __invoke(PurchaseOrder $order, User $actor, string $decision, ?string $note = null): void
    {
        DB::transaction(function () use ($order, $actor, $decision, $note) {
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($order->id);
            $allowed = match ($decision) {
                'pending' => in_array($order->approval_status, ['draft', 'rejected'], true),
                'approved', 'rejected' => $order->approval_status === 'pending',
            };

            if (! $order->purchase_request_id || $order->status !== 'draft' || ! $allowed) {
                throw ValidationException::withMessages(['status' => __('purchasing_approval.invalid_status')]);
            }

            if ($decision !== 'pending' && (int) $order->created_by === (int) $actor->id) {
                throw ValidationException::withMessages(['approver' => __('purchasing_approval.own_review')]);
            }

            if ($decision === 'approved' && ! $actor->signature_image) {
                throw ValidationException::withMessages(['signature' => __('purchasing_approval.signature_required')]);
            }

            $before = $order->toArray();
            $order->forceFill([
                'approval_status' => $decision,
                'approved_by' => $decision === 'approved' ? $actor->id : null,
                'approved_at' => $decision === 'approved' ? now() : null,
                'approver_name' => $decision === 'approved' ? $actor->name : null,
                'approval_signature' => $decision === 'approved' ? $actor->signature_image : null,
                'approval_note' => $note,
            ])->save();

            $this->audit->log(strtoupper($decision), 'PURCHASE_ORDER', $order->number, $order, $before, $order->toArray(), $actor->id);
        });
    }
}
