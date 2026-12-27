<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Entities;

use App\Modules\Parser\Application\Interfaces\ParserServiceInterface;
use App\Modules\Shared\Domain\ValueObjects\Meta;
use App\Modules\Shared\Domain\ValueObjects\Slug;
use InvalidArgumentException;

final class BrandEntity
{
    public const int DEFAULT_ID = 1;
    public const string IKEA = 'Икеа';
    public const string NONAME = 'NONAME';

    // ======================== Основные поля ========================
    public ?int $id = null {
        get => $this->id;
        set => $this->id = $value;
    }

    public string $name {
        get => $this->name;
        set => $this->name = $value;
    }

    public Slug $slug {
        get => $this->slug;
        set => $this->slug = $value;
    }

    public string $description = '' {
        get => $this->description;
        set => $this->description = $value;
    }

    public string $url = '' {
        get => $this->url;
        set => $this->url = $value;
    }

    /** @var array<string> */
    public array $sameAs = [] {
        get => $this->sameAs;
        set => $this->sameAs = $value;
    }

    public ?Meta $meta = null {
        get => $this->meta;
        set => $this->meta = $value;
    }

    public ?string $imageUrl = null {
        get => $this->imageUrl;
        set => $this->imageUrl = $value;
    }

    public ?int $currencyId = null {
        get => $this->currencyId;
        set => $this->currencyId = $value;
    }

    public int $sort = 0 {
        get => $this->sort;
        set => $this->sort = $value;
    }

    public int $discount = 0 {
        get => $this->discount;
        set => $this->discount = $value;
    }

    public ?string $country = null {
        get => $this->country;
        set => $this->country = $value;
    }

    public ?string $color = null {
        get => $this->color;
        set => $this->color = $value;
    }
    public ?string $tagLine = null {
        get => $this->tagLine;
        set => $this->tagLine = $value;
    }

    public ?string $parserClass = null {
        get => $this->parserClass;
        set => $this->parserClass = $value;
    }

    public function __construct(
        string $name,
        string $description = '',
        string $url = '',
        ?Slug $slug = null,
    ) {
        $this->name = $name;
        $this->description = $description;
        $this->url = $url;
        $this->slug = $slug ?? new Slug($name);
    }

    public function parser(): ParserServiceInterface
    {
        $parser = app()->make($this->parserClass);

        if (! $parser instanceof ParserServiceInterface) {
            throw new InvalidArgumentException(
                sprintf('Класс %s должен реализовывать %s', $this->parserClass, ParserServiceInterface::class)
            );
        }

        return $parser;
    }
}
