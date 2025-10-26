<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ContributionResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'member' => new MemberResource($this->whenLoaded('member')),
            'type' => $this->type,
            'amount' => $this->amount,
            'payment_method' => $this->payment_method,
            'payment_date' => $this->payment_date,
            'description' => $this->description,
            'status' => $this->status,
            'transaction_id' => $this->transaction_id,
            'notes' => $this->notes,
            'is_recurring' => $this->is_recurring,
            'recurring_frequency' => $this->recurring_frequency,
            'recurring_end_date' => $this->recurring_end_date,
            'is_tax_deductible' => $this->is_tax_deductible,
            'tax_deduction_amount' => $this->tax_deduction_amount,
            'is_anonymous' => $this->is_anonymous,
            'is_public' => $this->is_public,
            'receipt' => new ContributionReceiptResource($this->whenLoaded('receipt')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
            'formatted_amount' => $this->formatted_amount,
            'formatted_payment_date' => $this->formatted_payment_date,
            'formatted_created_at' => $this->formatted_created_at,
            'formatted_updated_at' => $this->formatted_updated_at,
            'can_be_refunded' => $this->canBeRefunded(),
            'is_completed' => $this->isCompleted(),
            'is_failed' => $this->isFailed(),
            'is_refunded' => $this->isRefunded(),
            'is_pending' => $this->isPending(),
            'has_receipt' => $this->hasReceipt(),
            'receipt_url' => $this->receipt_url,
            'member_name' => $this->member_name,
            'chapter_name' => $this->chapter_name,
            'type_label' => $this->type_label,
            'status_label' => $this->status_label,
            'payment_method_label' => $this->payment_method_label,
            'recurring_frequency_label' => $this->recurring_frequency_label,
            'tax_deductible_label' => $this->tax_deductible_label,
            'anonymous_label' => $this->anonymous_label,
            'public_label' => $this->public_label,
            'links' => [
                'self' => route('api.contributions.show', $this->id),
                'update' => route('api.contributions.update', $this->id),
                'delete' => route('api.contributions.destroy', $this->id),
                'receipt' => $this->hasReceipt() ? route('api.contributions.receipt', $this->id) : null,
                'mark_completed' => route('api.contributions.mark-completed', $this->id),
                'mark_failed' => route('api.contributions.mark-failed', $this->id),
                'refund' => route('api.contributions.refund', $this->id),
            ],
        ];
    }
} 