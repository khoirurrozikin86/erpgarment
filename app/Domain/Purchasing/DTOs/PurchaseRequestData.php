<?php

namespace App\Domain\Purchasing\DTOs;

class PurchaseRequestData
{
    public function __construct(
        public int $materialRequestId,
        public int $supplierId,
        public ?string $notes,
        public array $items,
        public ?string $documentDate = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            documentDate: $data['document_date'] ?? null,
            materialRequestId: (int) $data['material_request_id'],
            supplierId: (int) $data['supplier_id'],
            notes: $data['notes'] ?? null,
            items: $data['items'],
        );
    }
}
