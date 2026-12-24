<?php

namespace App\Modules\Catalog\Application\Actions\Modification;

use App\Modules\Catalog\Domain\Entities\ModificationEntity;
use App\Modules\Catalog\Domain\Interfaces\ModificationRepositoryInterface;

/**
 * Найти модификацию, в которую уже входит товар. Если товар не в модификации — null.
 */
readonly class FindModificationByProduct
{

    public function __construct(
        private ModificationRepositoryInterface $modificationRepository,

    )
    {
    }

    public function execute(int $productId): ?ModificationEntity
    {
        $viewData = $this->modificationRepository->findViewDataByProductId($productId);

        return $viewData === null
            ? null
            : $this->modificationRepository->getById($viewData->id);
    }
}
