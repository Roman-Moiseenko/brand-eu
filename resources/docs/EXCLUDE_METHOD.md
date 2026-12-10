# Контроллеры с методом `exclude` и их маршруты

Метод `exclude(int $id, int $productId, UserPermission $userPermission): JsonResponse` используется для исключения одного товара из связи с сущностью каталога (pivot). Он вызывается из фронтенда через `axios.delete(route('admin.catalog.{entity}.exclude', { id, productId }))` в компоненте [`TableRelation.vue`](resources/js/VueComponents/Product/TableRelation.vue).

Все маршруты находятся в файле [`app/Modules/Catalog/routes/web.php`](app/Modules/Catalog/routes/web.php).

## Общая сводка

| # | Контроллер | Метод | Имя маршрута | URI | Используемый UseCase |
|---|------------|-------|--------------|-----|----------------------|
| 1 | [`TagProductController`](app/Modules/Catalog/Presentation/Http/Controllers/Web/TagProductController.php:74) | `exclude` | `admin.catalog.tag.exclude` | `DELETE /admin/catalog/tag/{id}/exclude/{productId}` | [`DetachProductsToTagUseCase`](app/Modules/Catalog/Application/Actions/TagProduct/DetachProductsToTagUseCase.php:16) |
| 2 | [`EquivalentController`](app/Modules/Catalog/Presentation/Http/Controllers/Web/EquivalentController.php:161) | `exclude` | `admin.catalog.equivalent.exclude` | `DELETE /admin/catalog/equivalent/{id}/exclude/{productId}` | [`DetachProductsFromEquivalentUseCase`](app/Modules/Catalog/Application/Actions/EquivalentProduct/DetachProductsFromEquivalentUseCase.php:26) |
| 3 | [`GroupProductController`](app/Modules/Catalog/Presentation/Http/Controllers/Web/GroupProductController.php:97) | `exclude` | `admin.catalog.group.exclude` | `DELETE /admin/catalog/group/{id}/exclude/{productId}` | [`DetachProductsFromGroupUseCase`](app/Modules/Catalog/Application/Actions/GroupProduct/DetachProductsFromGroupUseCase.php:26) |

---

## 1. TagProductController

**Файл:** [`app/Modules/Catalog/Presentation/Http/Controllers/Web/TagProductController.php`](app/Modules/Catalog/Presentation/Http/Controllers/Web/TagProductController.php:74)

**Маршрут (объявлен в [`web.php`](app/Modules/Catalog/routes/web.php:115)):**

```php
Route::delete('/{id}/exclude/{productId}', [TagProductController::class, 'exclude'])->name('exclude');
```

- Полное имя маршрута: `admin.catalog.tag.exclude`
- URI: `DELETE /admin/catalog/tag/{id}/exclude/{productId}`
- Префикс группы: `admin/catalog` + `as = admin.catalog.` + `prefix = tag` + `as = tag.`

**Реализация метода:**

```php
public function exclude(int $id, int $productId, UserPermission $userPermission): JsonResponse
{
    $this->detachProductsToTagUseCase->execute($id, [$productId], $userPermission);

    return response()->json(['message' => 'Товар исключён'], Response::HTTP_OK);
}
```

**UseCase:** [`DetachProductsToTagUseCase`](app/Modules/Catalog/Application/Actions/TagProduct/DetachProductsToTagUseCase.php:16)
- Проверяет право `catalog.product.edit`
- Вызывает `TagProductRepositoryInterface::detachProducts($tagId, $productIds)`

---

## 2. EquivalentController

**Файл:** [`app/Modules/Catalog/Presentation/Http/Controllers/Web/EquivalentController.php`](app/Modules/Catalog/Presentation/Http/Controllers/Web/EquivalentController.php:161)

**Маршрут (объявлен в [`web.php`](app/Modules/Catalog/routes/web.php:127)):**

```php
Route::delete('/{id}/exclude/{productId}', [EquivalentController::class, 'exclude'])->name('exclude');
```

- Полное имя маршрута: `admin.catalog.equivalent.exclude`
- URI: `DELETE /admin/catalog/equivalent/{id}/exclude/{productId}`
- Префикс группы: `admin/catalog` + `as = admin.catalog.` + `prefix = equivalent` + `as = equivalent.`

**Реализация метода:**

```php
public function exclude(int $id, int $productId, UserPermission $userPermission): JsonResponse
{
    $this->detachProductsFromEquivalentUseCase->execute($id, [$productId], $userPermission);

    return response()->json(['message' => 'Товар исключён'], SymfonyResponse::HTTP_OK);
}
```

**UseCase:** [`DetachProductsFromEquivalentUseCase`](app/Modules/Catalog/Application/Actions/EquivalentProduct/DetachProductsFromEquivalentUseCase.php:26)
- Проверяет право `catalog.product.edit`
- Вызывает `EquivalentProductRepositoryInterface::detachProducts($equivalentId, $productIds)`

---

## 3. GroupProductController

**Файл:** [`app/Modules/Catalog/Presentation/Http/Controllers/Web/GroupProductController.php`](app/Modules/Catalog/Presentation/Http/Controllers/Web/GroupProductController.php:97)

**Маршрут (объявлен в [`web.php`](app/Modules/Catalog/routes/web.php:142)):**

```php
Route::delete('/{id}/exclude/{productId}', [GroupProductController::class, 'exclude'])->name('exclude');
```

- Полное имя маршрута: `admin.catalog.group.exclude`
- URI: `DELETE /admin/catalog/group/{id}/exclude/{productId}`
- Префикс группы: `admin/catalog` + `as = admin.catalog.` + `prefix = group` + `as = group.`

**Реализация метода:**

```php
public function exclude(int $id, int $productId, UserPermission $userPermission): JsonResponse
{
    $this->detachProductsFromGroupUseCase->execute($id, [$productId], $userPermission);

    return response()->json(['message' => 'Товар исключён'], Response::HTTP_OK);
}
```

**UseCase:** [`DetachProductsFromGroupUseCase`](app/Modules/Catalog/Application/Actions/GroupProduct/DetachProductsFromGroupUseCase.php:26)
- Проверяет право `catalog.product.edit`
- Вызывает `GroupProductRepositoryInterface::detachProducts($groupId, $productIds)`

---

## Замечания

- Все три метода выполняют одну и ту же задачу: отвязать один товар (`$productId`) от сущности (`$id`) через pivot-таблицу, используя соответствующий `DetachProducts*UseCase`.
- Все три UseCase проверяют одно и то же право доступа: `catalog.product.edit`.
- Методы возвращают JSON-ответ со статусом `200 OK` и сообщением `'Товар исключён'`.
- Маршруты зарегистрированы внутри группы с middleware `role:admin|staff`, поэтому доступны только ролям `admin` и `staff`.
