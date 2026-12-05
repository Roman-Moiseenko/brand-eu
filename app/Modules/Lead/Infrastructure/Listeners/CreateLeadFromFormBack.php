<?php

namespace App\Modules\Lead\Infrastructure\Listeners;

use App\Modules\Lead\Application\Actions\CreateLeadFromFormUseCase;
use App\Modules\Shared\Infrastructure\Events\LeadFormCollected;

readonly class CreateLeadFromFormBack
{
    /**
     * Create the event listener.
     */
    public function __construct(private CreateLeadFromFormUseCase $useCase)
    {
    }

    /**
     * Handle the event.
     */
    public function handle(LeadFormCollected $form): void
    {
        $this->useCase->execute($form->leadData);
    }
}
