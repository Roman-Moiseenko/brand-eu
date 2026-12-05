<?php

namespace App\Modules\Shared\Infrastructure\Events;

use App\Modules\Shared\Application\DTOs\Lead\LeadSourceOrderData;

readonly class LeadOrderCollected extends CustomEvent
{
    public function __construct(
        public LeadSourceOrderData $leadData
    ) {}
}
