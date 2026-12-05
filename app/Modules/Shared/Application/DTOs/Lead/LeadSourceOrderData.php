<?php

namespace App\Modules\Shared\Application\DTOs\Lead;

readonly class LeadSourceOrderData
{

    public function __construct(
        public int $id,
        public string $able,
        public int $orderId,
        public int $clientId,
    )
    {

    }

    public static function fromEntity(object $entity): self
    {
        return new self(
            id: $entity->id,
            able: $entity->able,
            orderId: $entity->orderId,
            clientId: $entity->clientId,
        );
    }
}
