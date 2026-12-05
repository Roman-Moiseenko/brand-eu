<?php

namespace App\Modules\Shared\Infrastructure\Events;

use App\Modules\Shared\Application\DTOs\Lead\LeadSourceFormData;

readonly class LeadFormCollected extends CustomEvent
{
    public function __construct(
        public LeadSourceFormData $leadData
    ) {}
}
