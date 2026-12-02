<?php

namespace App\Modules\Output\Application\DTOs\Feed;

use Spatie\LaravelData\Data;

class FeedProductParamData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $value,
    ) {}
}
