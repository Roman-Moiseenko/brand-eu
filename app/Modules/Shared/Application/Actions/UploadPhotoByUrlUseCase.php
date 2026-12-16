<?php

declare(strict_types=1);

namespace App\Modules\Shared\Application\Actions;

use App\Modules\Base\Service\HttpPage;
use App\Modules\Shared\Application\DTOs\Photo\PhotoUploadByUrlData;
use App\Modules\Shared\Application\DTOs\Photo\PhotoUploadData;
use App\Modules\Shared\Domain\Entities\PhotoEntity;
use App\Modules\Shared\Domain\Entities\UserPermission;
use App\Modules\Setting\Entity\Settings;
use App\Modules\Shared\Domain\ValueObjects\QueueName;
use App\Modules\Shared\Infrastructure\Job\RemoveTempPhotoJob;
use Illuminate\Http\UploadedFile;

readonly class UploadPhotoByUrlUseCase
{
    public function __construct(
        private UploadPhotoUseCase $uploadPhotoUseCase,
    )
    {
    }

    public function execute(PhotoUploadByUrlData $dto): ?PhotoEntity
    {
        $uploadedFile = $this->downloadFile($dto->url, $dto->isProxy);

        if ($uploadedFile === null) {
            return null;
        }

        $uploadDto = new PhotoUploadData(
            imageableId: $dto->imageableId,
            modelType: $dto->modelType,
            type: $dto->type,
            file: $uploadedFile,
        );

        return $this->uploadPhotoUseCase->execute($uploadDto);
    }

    private function downloadFile(string $url, bool $isProxy): ?UploadedFile
    {
      //  $settings = app()->make(Settings::class);


        $storage = public_path() . '/temp/';
        $uploadFileName = basename($url);
        $ext = pathinfo($uploadFileName, PATHINFO_EXTENSION);
        if (empty($ext)) {
            $ext = 'webp';
        }
        $fullFilename = $storage . uniqid() . '.' . $ext;

        try {
            if ($isProxy) {
                $http = new HttpPage();
                $content = $http->getPage($url);
                if ($content === null) {
                    throw new \RuntimeException('Получен пустой ответ от сервера');
                }
                $fp = fopen($fullFilename, 'x');
                fwrite($fp, $content);
                fclose($fp);
            } else {
                copy($url, $fullFilename);
            }
        } catch (\Throwable $e) {
            \Log::error('Ошибка скачивания изображения: ' . $e->getMessage() . ' URL: ' . $url);
            return null;
        }

        if (!file_exists($fullFilename)) {
            return null;
        }
        RemoveTempPhotoJob::dispatch($fullFilename)->delay(now()->addMinutes(1))->onQueue(QueueName::PHOTO);

        return new UploadedFile(
            $fullFilename,
            $uploadFileName,
            null,
            null,
            true,
        );
    }
}
