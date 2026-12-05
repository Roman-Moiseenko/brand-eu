<?php
declare(strict_types=1);

use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Setting\Entity\Settings;
use App\Modules\Shop\Repository\SlugRepository;
use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

/** @var Settings $settings */
$settings = app()->make(Settings::class);

Breadcrumbs::for('shop.home', function (BreadcrumbTrail $trail) use ($settings) {
    $trail->push($settings->web->breadcrumbs_home, route('shop.home'));
});

/**  S H O P */
/**  Пример рекурсии для вложенных категорий и товара */
Breadcrumbs::for('shop.category.index', function (BreadcrumbTrail $trail) { //Без указания главной - home
    $trail->parent('shop.home');
    $trail->push('Каталог', route('shop.category.index'));
});
Breadcrumbs::for('shop.novelty', function (BreadcrumbTrail $trail) { //Без указания главной - home
    $trail->parent('shop.category.index');
    $trail->push('Новинки', route('shop.novelty'));
});
Breadcrumbs::for('shop.product.search-index', function (BreadcrumbTrail $trail) { //Без указания главной - home
    $trail->parent('shop.category.index');
    $trail->push('Страница поиска', route('shop.product.search'));
});

Breadcrumbs::for('shop.category.view', function (BreadcrumbTrail $trail, $slug) use ($settings) { //Без указания главной - home
    $category = (new SlugRepository())->CategoryBySlug($slug);
    if (is_null($category)) {
        $trail->parent('shop.category.index');
    } else {
        if ($category->parent) {
            $trail->parent('shop.category.view', $category->parent_id);
        } else {
            $trail->parent('shop.category.index');
        }
        $trail->push($category->name, route('shop.category.view', $category->slug));
    }
});

// ПО КОМНАТАМ
Breadcrumbs::for('shop.room.index', function (BreadcrumbTrail $trail) { //Без указания главной - home
    $trail->parent('shop.home');
    $trail->push('По комнатам', route('shop.room.index'));
});

Breadcrumbs::for('shop.room.view', function (BreadcrumbTrail $trail, $slug) use ($settings) { //Без указания главной - home
    $room = (new SlugRepository())->RoomBySlug($slug);
    if (is_null($room)) {
        $trail->parent('shop.room.index');

    } else {
        if (!is_null($room->parent_id)) {
            $trail->parent('shop.room.view', $room->parent_id);
        } else {
            $trail->parent('shop.room.index');
        }
        $trail->push($room->name, route('shop.room.view', $room->slug));
    }
});

//Для товара собираем из предыдущих
Breadcrumbs::for('shop.product.view', function (BreadcrumbTrail $trail, $slug) {
    $product = (new SlugRepository())->getProductBySlug($slug);
    //$trail->parent('shop', $product->shop); //Крошка - Home > Магазин xxx >
    if (is_null($product)) {
        $trail->parent('shop.category.index');
        $trail->push('Товар не найден'); // Крошка - Товар

    } else {
        $trail->parent('shop.category.view', $product->main_category_id); //Крошка - Категория > Подкатегория >
        $trail->push($product->name, route('shop.product.view', $product->slug)); // Крошка - Товар
    }
});
//Черновик
Breadcrumbs::for('shop.product.view-draft', function (BreadcrumbTrail $trail, Product $product) {
    if (is_null($product->main_category_id)) {
        $trail->parent('shop.category.index');
    } else {
        $trail->parent('shop.category.view', $product->main_category_id);
    }
    $trail->push($product->name, route('shop.product.view-draft', $product)); // Крошка - Товар
});

Breadcrumbs::for('shop.page.view', function (BreadcrumbTrail $trail, $slug) {
    $page = (new SlugRepository())->PageBySlug($slug);
    $trail->parent('shop.home');
    $trail->push($page->name, route('shop.page.view', $slug));
});
Breadcrumbs::for('shop.posts.view', function (BreadcrumbTrail $trail, $slug) {
    $posts = (new SlugRepository())->PostCategoryBySlug($slug);
    $trail->parent('shop.home');
    $trail->push($posts->name, route('shop.posts.view', $slug));
});
Breadcrumbs::for('shop.post.view', function (BreadcrumbTrail $trail, $slug) {
    /** @var \App\Modules\Page\Entity\Post $post */
    $post = (new SlugRepository())->PostBySlug($slug);
    $trail->parent('shop.posts.view', $post->category->slug);
    $trail->push($post->name, route('shop.post.view', $slug));
});
Breadcrumbs::for('shop.brand.index', function (BreadcrumbTrail $trail) {
    $trail->parent('shop.home');
    $trail->push('Бренды', route('shop.brand.index'));
});

Breadcrumbs::for('shop.brand.view', function (BreadcrumbTrail $trail, $slug) {
    $brand = (new SlugRepository())->BrandBySlug($slug);
    $trail->parent('shop.brand.index');
    $trail->push($brand->name, route('shop.brand.view', $slug));
});






Breadcrumbs::for('shop.promotion.view', function (BreadcrumbTrail $trail, $slug) {

    $promotion = (new SlugRepository())->getPromotionBySlug($slug);
    $trail->parent('shop.home');
    $trail->push('Акция ' . $promotion->name, route('shop.promotion.view', $slug));
});

Breadcrumbs::for('shop.group.view', function (BreadcrumbTrail $trail, $slug) {

    $group = (new SlugRepository())->getGroupBySlug($slug);
    $trail->parent('shop.home');
    $trail->push('Группа товаров ' . $group->name, route('shop.group.view', $slug));
});

Breadcrumbs::for('errors.404', function (BreadcrumbTrail $trail) {
    $trail->parent('shop.home');
    $trail->push('Страница не найдена');
});

Breadcrumbs::for('shop.cart.view', function (BreadcrumbTrail $trail) {
    $trail->parent('shop.home');
    $trail->push('Корзина', route('shop.cart.view'));
});


Breadcrumbs::for('cabinet.order.create', function (BreadcrumbTrail $trail) {
    $trail->parent('shop.cart.view');
    $trail->push('Оформить заказ', route('cabinet.order.create'));
});
