<?php

namespace App\Modules\Parser\Infrastructure\Mappers;

class SizeMapper
{
    /**
     * @param string $size
     * @param int|null $sizeId - на будущее (id секти в которую надо конвертировать)
     * @return string
     */
    public function map(string $size, ?string $brandName = null): string
    {

        // "9,5 / 44" → "44"; "XL" → "XL"

        if (is_null($brandName) || $brandName == 'Babolat') {
            if (str_contains($size, '/')) {
                $parts = explode('/', $size);
                $size = trim(end($parts));
            }
        }
        $size = str_replace('.',',', $size);


        return $size;
    }
}
