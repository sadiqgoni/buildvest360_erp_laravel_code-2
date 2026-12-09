<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\StockMovement;

class ProcurementService
{
    /**
     * Award a quotation: reject siblings, close the RFQ and issue a purchase order.
     */
    public function awardQuotation(Quotation $quotation, ?string $issuedBy = null): PurchaseOrder
    {
        $quotation->forceFill(['status' => 'Awarded'])->saveQuietly();

        $quotation->rfq->quotations()
            ->whereKeyNot($quotation->id)
            ->update(['status' => 'Rejected']);

        $quotation->rfq->forceFill(['status' => 'Awarded'])->saveQuietly();

        $po = PurchaseOrder::query()->create([
            'project_id' => $quotation->rfq->project_id,
            'supplier_id' => $quotation->supplier_id,
            'quotation_id' => $quotation->id,
            'total_amount' => $quotation->total_amount,
            'expected_delivery_date' => $quotation->delivery_days
                ? now()->addDays($quotation->delivery_days)
                : null,
            'status' => 'Issued',
            'issued_by' => $issuedBy,
        ]);

        foreach ($quotation->items as $item) {
            $po->items()->create([
                'item_name' => $item->item_name,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'unit_price' => $item->unit_price,
            ]);
        }

        return $po;
    }

    /**
     * Verify a delivery at the store: stock in every PO item and close the loop.
     */
    public function verifyDelivery(Delivery $delivery, ?string $verifiedBy = null): void
    {
        $po = $delivery->purchaseOrder;

        foreach ($po->items as $item) {
            $inventoryItem = InventoryItem::query()->firstOrCreate(
                ['item_name' => $item->item_name],
                ['unit' => $item->unit, 'quantity_on_hand' => 0],
            );

            StockMovement::query()->create([
                'inventory_item_id' => $inventoryItem->id,
                'project_id' => $po->project_id,
                'movement_type' => 'Stock In',
                'quantity' => $item->quantity,
                'reference' => $delivery->delivery_number . ' / ' . $po->po_number,
                'moved_by' => $verifiedBy,
                'moved_at' => $delivery->delivered_at ?? now(),
            ]);
        }

        $delivery->forceFill([
            'status' => 'Verified',
            'received_by' => $verifiedBy ?? $delivery->received_by,
        ])->saveQuietly();

        $po->forceFill(['status' => 'Delivered'])->saveQuietly();
    }
}
