<?php

namespace App\Http\Resources;

use App\Models\SalesInvoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SalesInvoice */
class SalesInvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_no' => $this->invoice_no,
            'customer_id' => $this->customer_id,
            'customer' => CustomerResource::make($this->whenLoaded('customer')),
            // Set when this invoice settled a repair rather than a counter
            // sale; the screens read it to badge the row and link the device.
            'repair_id' => $this->repair_id,
            'is_repair' => $this->isRepairInvoice(),
            'repair' => RepairLinkResource::make($this->whenLoaded('repair')),
            'invoice_date' => $this->invoice_date?->format('Y-m-d'),
            'due_date' => $this->due_date?->format('Y-m-d'),
            'status' => $this->status,
            'discount_type' => $this->discount_type,
            'discount_value' => $this->discount_value,
            'discount_amount' => $this->discount_amount,
            'subtotal' => $this->subtotal,
            'total' => $this->total,
            'paid_amount' => $this->paid_amount,
            'remaining' => $this->remaining,
            'notes' => $this->notes,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator ? ['id' => $this->creator->id, 'name' => $this->creator->name] : null),
            'posted_by' => $this->posted_by,
            'posted_at' => $this->posted_at?->toISOString(),
            'poster' => $this->whenLoaded('poster', fn () => $this->poster ? ['id' => $this->poster->id, 'name' => $this->poster->name] : null),
            'cancelled_by' => $this->cancelled_by,
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'canceller' => $this->whenLoaded('canceller', fn () => $this->canceller ? ['id' => $this->canceller->id, 'name' => $this->canceller->name] : null),
            'cancellation_reason' => $this->cancellation_reason,
            'items' => SalesInvoiceItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
