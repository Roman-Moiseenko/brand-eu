<?php

namespace App\Modules\Shop\Domain\Schema;

readonly class CollectionPageSchema implements SchemaElement
{
    /**
     * @param string[] $items Список URL товаров
     */
    public function __construct(
        private string $name,
        private string $url,
        private array $items,
    ) {}

    public function toArray(): array
    {
        $listItems = [];

        foreach ($this->items as $index => $url) {
            $listItems[] = [
                '@type'    => 'ListItem',
                'position' => $index + 1,
                'url'      => $url,
            ];
        }

        return [
            '@type' => 'CollectionPage',
            'name'  => $this->name,
            'url'   => $this->url,
            'mainEntity' => [
                '@type'           => 'ItemList',
                'name'            => $this->name,
                'numberOfItems'   => count($this->items),
                'itemListOrder'   => 'https://schema.org/ItemListOrderAscending',
                'itemListElement' => $listItems,
            ],
        ];
    }
}
