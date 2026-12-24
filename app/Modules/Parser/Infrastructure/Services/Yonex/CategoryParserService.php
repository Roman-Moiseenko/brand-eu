<?php

namespace App\Modules\Parser\Infrastructure\Services\Yonex;

use App\Modules\Parser\Infrastructure\Services\YonexParserService;
use DOMDocument;
use DOMXPath;
use RuntimeException;

class CategoryParserService
{

    public function getMain(?string $html, string $baseUrl): array
    {
        $dom = new DOMDocument();
        // подавляем предупреждения о невалидном HTML
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        // 1. Находим главное меню
        $menu = $xpath->query('//ul[@id="block-menu-main"]')->item(0);
        if (!$menu) throw new RuntimeException('Меню #block-menu-main не найдено');


        $result = [];

        // 2. Только два главных раздела: li с классом nav-ikony
        $topItems = $xpath->query('./li[contains(concat(" ", normalize-space(@class), " "), " nav-ikony ")]', $menu);

        foreach ($topItems as $li) {
            // название главной категории — прямой дочерний <span>
            $span = $xpath->query('./span', $li)->item(0);
            if (!$span) {
                continue;
            }
            $mainName = trim($span->textContent);

            $subs = [];

            // 3. Подкатегории — li.has-link внутри dropdown-menu
            $subItems = $xpath->query('.//ul[contains(@class,"dropdown-menu")]/li[contains(concat(" ", normalize-space(@class), " "), " has-link ")]', $li);

            foreach ($subItems as $subLi) {
                $a = $xpath->query('./a[@href]', $subLi)->item(0);
                if (!$a) {
                    continue;
                }

                $href = $a->getAttribute('href');
                $img = $xpath->query('./img', $subLi)->item(0);

                $subs[] = [
                    'name' => trim($a->textContent),
                    'url' => rtrim($baseUrl, '/') . '/' . ltrim($href, '/'),
                    'img' => $img ? $img->getAttribute('src') : null,
                ];
            }

            $result[] = [
                'name' => $mainName,
                'children' => $subs,
            ];
        }

        return $result;
    }

    /**
     * Извлекает подкатегории 3-го уровня со страницы категории 2-го уровня.
     *
     * @param string $html HTML страницы категории 2-го уровня
     * @param string $catUrl URL этой категории (напр. https://www.yonex.pl/tenis/akcesoria-do-tenisa)
     * @return array           [
     *                           'category' => ['name' => 'Akcesoria do tenisa', 'url' => '...', 'id' => '1098537137'],
     *                           'parent'   => ['name' => 'Tenis', 'id' => '1553718718'],
     *                           'children' => [
     *                               ['name' => 'OWIJKI', 'url' => '...', 'id' => '1039629459'],
     *                               ...
     *                           ],
     *                         ]
     */
    public function getChildren(string $html, string $catUrl): array
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        // 1. Боковое меню категорий
        $sidebar = $xpath->query('//div[@id="sidebar"]//div[contains(@class,"sidebar-categories")]')->item(0);
        if (!$sidebar) {
            throw new RuntimeException('Боковое меню категорий (#sidebar .sidebar-categories) не найдено');
        }

        // 2. Название родительской (2-й) категории — <div class="title size-m">
        $parentTitleNode = $xpath->query('.//div[contains(@class,"title")]', $sidebar)->item(0);
        $parentName = $parentTitleNode ? trim($parentTitleNode->textContent) : null;

        // 3. Активный пункт 2-го уровня (li.m1.active) — это текущая категория
        $activeLi = $xpath->query('.//ul[contains(@class,"nav-sidebar")]/li[contains(concat(" ", normalize-space(@class), " "), " m1 ") and contains(concat(" ", normalize-space(@class), " "), " active ")]', $sidebar)->item(0);

        $currentId = null;
        $currentName = null;
        $currentUrl = $catUrl;

        if ($activeLi) {
            $dataItem = $activeLi->getAttribute('data-item'); // "1098537137,1553718718"
            $parts = explode(',', $dataItem);
            $currentId = $parts[0] ?? null;

            $a = $xpath->query('./a[@href]', $activeLi)->item(0);
            if ($a) {
                $currentName = trim($a->textContent);
                $currentUrl = rtrim($catUrl, '/');
            }
        }

        if ($currentId === null) {
            throw new RuntimeException('Не удалось определить ID текущей категории 2-го уровня (li.m1.active)');
        }

        // 4. Собираем li.m2, у которых второй ID в data-item == ID текущей категории
        $children = [];
        $m2Items = $xpath->query('.//ul[contains(@class,"nav-sidebar")]/li[contains(concat(" ", normalize-space(@class), " "), " m2 ")]', $sidebar);

        foreach ($m2Items as $li) {
            $dataItem = $li->getAttribute('data-item'); // "1039629459,1098537137"
            $parts = explode(',', $dataItem);
            if (count($parts) < 2) {
                continue;
            }
            [$childId, $parentId] = $parts;

            // фильтруем только подкатегории текущей категории
            if ($parentId !== $currentId) {
                continue;
            }

            $a = $xpath->query('./a[@href]', $li)->item(0);
            if (!$a) {
                continue;
            }

            $href = $a->getAttribute('href');

            $children[] = [
                'id' => $childId,
                'name' => trim($a->textContent),
                'url' => YonexParserService::URL_CATEGORIES . $href,
                // относительный путь тоже полезен
                'path' => $href,
            ];
        }

        return $children;
    }
}
