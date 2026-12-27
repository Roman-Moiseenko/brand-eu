<?php

declare(strict_types=1);

namespace App\Console\Commands\Test;

use App\Modules\Catalog\Domain\Entities\SizeGridEntity;
use App\Modules\Catalog\Domain\Entities\SizeGridValueEntity;
use App\Modules\Catalog\Domain\Interfaces\SizeGridRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\SizeGridDimension;
use Illuminate\Console\Command;

class CopySizeGridSizesCommand extends Command
{
    protected $signature = 'test:copy-size-grid-sizes';

    protected $description = 'Копирует размеры (ось size) из сетки id=1 в сетку id=13 без оси полнота (width)';

    public function handle(SizeGridRepositoryInterface $sizeGridRepository): void
    {
        $sourceId = 1;
        $targetId = 13;

        $source = $sizeGridRepository->getById($sourceId);

        // Находим ось "Размер" (size) в исходной сетке
        $sizeDimension = null;
        foreach ($source->dimensions as $dimension) {
            if ($dimension->code === SizeGridDimension::DIMENSION_SIZE) {
                $sizeDimension = $dimension;
                break;
            }
        }

        if ($sizeDimension === null) {
            $this->error("В сетке id={$sourceId} не найдена ось 'size'.");
            return;
        }

        // Копируем только значения оси size
        $sizeValues = array_map(
            fn(SizeGridValueEntity $value) => new SizeGridValueEntity(
                dimensionCode: $value->dimensionCode,
                value: $value->value,
                label: $value->label,
                sortOrder: $value->sortOrder,
                isActive: $value->isActive,
            ),
            $source->getValuesByDimension(SizeGridDimension::DIMENSION_SIZE),
        );

        // Берём существующую сетку id=13 или создаём новую
        $target = $this->loadOrCreate($sizeGridRepository, $targetId, $source->name);

        // В целевой сетке остаётся только ось "Размер"
        $target->dimensions = [$sizeDimension];
        $target->values = $sizeValues;

        $saved = $sizeGridRepository->save($target);

        $this->info(sprintf(
            'Готово: сетка id=%d "%s", осей: %d, значений size: %d',
            $saved->id,
            $saved->name,
            count($saved->dimensions),
            count($saved->getValuesByDimension(SizeGridDimension::DIMENSION_SIZE)),
        ));
    }

    private function loadOrCreate(SizeGridRepositoryInterface $repository, int $id, string $name): SizeGridEntity
    {
        try {
            return $repository->getById($id);
        } catch (\Throwable) {
            return new SizeGridEntity(name: $name);
        }
    }
}
