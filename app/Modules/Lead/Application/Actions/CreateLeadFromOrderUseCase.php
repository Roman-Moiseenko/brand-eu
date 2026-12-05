<?php

namespace App\Modules\Lead\Application\Actions;

use App\Modules\Auth\Application\Actions\Client\FindClientByContactUseCase;
use App\Modules\Auth\Application\DTOs\Client\FindClientByContactData;
use App\Modules\Lead\Domain\Entities\LeadEntity;
use App\Modules\Lead\Domain\Interfaces\LeadRepositoryInterface;
use App\Modules\Lead\Domain\ValueObjects\LeadDataField;
use App\Modules\Lead\Domain\ValueObjects\LeadStatusValue;
use App\Modules\Order\Domain\Interfaces\OrderRepositoryInterface;
use App\Modules\Shared\Application\DTOs\Lead\LeadSourceFormData;
use App\Modules\Shared\Application\DTOs\Lead\LeadSourceOrderData;

readonly class CreateLeadFromOrderUseCase
{
    public function __construct(
        private LeadRepositoryInterface    $leadRepository,
    ) {}

    public function execute(LeadSourceOrderData $dto): LeadEntity
    {
        $lead = new LeadEntity(
            leadableId: $dto->id,
            leadableType: $dto->able,
            data: [],
        );
        $lead->orderId = $dto->orderId;
        $lead->clientId = $dto->clientId;
        $lead->name = 'Заказ с сайта';

        $lead->addStatus(new LeadStatusValue(LeadStatusValue::NEW_LEAD));

        return $this->leadRepository->save($lead);
    }
}
