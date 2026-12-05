<?php

namespace App\Modules\Lead\Infrastructure\Listeners;

use App\Modules\Lead\Application\Actions\CreateLeadFromFormUseCase;
use App\Modules\Lead\Application\Actions\CreateLeadFromOrderUseCase;
use App\Modules\Shared\Infrastructure\Events\LeadFormCollected;
use App\Modules\Shared\Infrastructure\Events\LeadOrderCollected;

readonly class CreateLeadFromOrderBack
{
    /**
     * Create the event listener.
     */
    public function __construct(private CreateLeadFromOrderUseCase $useCase)
    {
    }

    /**
     * Handle the event.
     */
    public function handle(LeadOrderCollected $order): void
    {
        $this->useCase->execute($order->leadData);
    }
}
