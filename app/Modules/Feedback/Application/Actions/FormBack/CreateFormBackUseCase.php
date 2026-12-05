<?php

declare(strict_types=1);

namespace App\Modules\Feedback\Application\Actions\FormBack;

use App\Modules\Feedback\Application\DTOs\FormBack\FormBackCreateData;
use App\Modules\Feedback\Domain\Entities\FormBackEntity;
use App\Modules\Feedback\Domain\Interfaces\FormBackRepositoryInterface;
use App\Modules\Shared\Application\DTOs\Lead\LeadSourceFormData;
use App\Modules\Shared\Infrastructure\Events\LeadFormCollected;
use Illuminate\Events\Dispatcher;

readonly class CreateFormBackUseCase
{
    public function __construct(
        private FormBackRepositoryInterface $formBackRepository,
        private Dispatcher $dispatcher,
    ) {}

    public function execute(FormBackCreateData $dto): FormBackEntity
    {
        // Определяем form_name из данных формы
        $formName = $dto->data['form'] ?? $dto->data['form_name'] ?? 'unknown';

        $formBack = new FormBackEntity(
            url: $dto->url,
            formName: $formName,
            data: $dto->data,
        );
        $formBack->createdAt = new \DateTimeImmutable();

        $formBack = $this->formBackRepository->save($formBack);

        $leadData = new LeadSourceFormData(
            id: $formBack->id,
            able: 'feedback.form',
            data: $formBack->data,
        );
        // Отправляем событие
        $this->dispatcher->dispatch(new LeadFormCollected($leadData));

        return $formBack;
    }
}
