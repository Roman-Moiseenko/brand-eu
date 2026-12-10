# Гайд по текущему стилю фронтенда (brand-eu)

Единая система оформления магазина. Все новые блоки пишутся по **BEM**, используют
переменные палитры и семантические радиусы, описанные ниже. Старые бутстрап-классы
(`box-card`, `fs-*`, `btn-*`, `var(--bs-*)`) считаются устаревшими и заменяются на
собственные классы.

---

## 1. Палитра

```scss
$main-color:   #0a0a0a;   // основной (тёмный) — текст, кнопки, фон шапки/подвала
$second-color: #f5f5f5;   // вторичный (светлый) — подложки, фоны карточек
$accent-color: #bbf451;   // акцент (лайм) — кнопки CTA, бейджи, выделение
$light-color:  #ffffff;
```

Дополнительные служебные:

```scss
$black: #000000;
$white: #ffffff;
$gray: #e8e8e8;        // границы, разделители
$light-gray: #6b6b6b;  // вторичный текст
$dark-gray: #3c3b3b;   // hover тёмных кнопок
$red: #ff4a4a;
$green: #56ab56;
```

Правила:
- Тёмная кнопка/фон — `$main-color`, текст на ней `#fff`.
- Кнопка CTA — `$accent-color`, текст на ней `$main-color`.
- Светлая подложка карточек — `$second-color`.
- Второстепенный текст — `$light-gray`.
- Разделители/рамки — `$gray`.

---

## 2. Радиусы (семантические, не по размеру)

```scss
$radius-pill:    999px;  // пилюли: поиск, кнопки-пилюли, счётчики, бейджи
$radius-circle:  50%;    // круглые: иконки, аватарки, круглые кнопки
$radius-tile:    24px;   // крупные плитки и баннеры (модалки, карточки)
$radius-control: 12px;   // поля ввода, кнопки форм, мелкие карточки
$radius-tag:     8px;    // плашки, чипы, мелкие изображения
$radius-dot:     4px;    // точки, индикаторы
```

---

## 3. Структура SCSS

Точка входа — [`resources/sass/frontend.scss`](../sass/frontend.scss). Порядок импортов
(в конце — переопределения нового стиля):

```scss
@import "frontend/variables";
// ... bootstrap, font-awesome ...
@import "frontend/menu";
@import "frontend/cart_page";
@import "frontend/order_page";
@import "frontend/home_page";
@import "frontend/cabinet";
@import "frontend/catalog";
@import "frontend/products";
@import "frontend/filter";
@import "frontend/product_view";   // страница товара
@import "frontend/cookie";
@import "frontend/widgets";        // импортирует widgets/_*.scss
@import "frontend/footer";
@import "frontend/components";     // пагинация, попапы, кабинет, корзина, cookie, auth
```

Файлы нового стиля:
- [`_product_view.scss`](../sass/frontend/_product_view.scss) — каркас страницы товара, размеры-плитки, табы.
- [`_components.scss`](../sass/frontend/_components.scss) — переопределения пагинации, модалок, кабинета, корзины, cookie, auth.
- [`widgets/_*.scss`](../sass/frontend/widgets/) — стили виджетов (см. раздел 6).

---

## 4. Общие приёмы

**Полноширинный фон блока** (фон «от края до края» внутри контейнера):

```scss
background: $main-color;
box-shadow: 0 0 0 100vmax $main-color;
clip-path: inset(0 -100vmax);
```

Применяется в классах `.widget--bg-main` и `.widget--bg-second`.

**Карточки**: `border-radius: $radius-control` + лёгкая тень
`box-shadow: 0 2px 14px rgba(0,0,0,0.06)`.

**Кнопка CTA**: фон `$accent-color`, текст `$main-color`, радиус `$radius-pill`/`$radius-control`.

---

## 5. Страницы и блоки

### 5.1 Шапка (`resources/views/shop/header.blade.php`)
Классы в [`_menu.scss`](../sass/frontend/_menu.scss):

- `.menu-bottom` — тёмная полоса (`$main-color`), `.menu-container` — внутренний контейнер.
- `.menu-bottom-catalog`, `.menu-bottom-search`, `.menu-bottom-profile`.
- `.menu-mobile` — нижнее мобильное меню; пункт `.menu-mobile__link`, иконка `.menu-mobile__icon`.
- Счётчики `.counter` — акцентная пилюля (`$accent-color`, текст `$main-color`, `$radius-pill`).
- Выпадающие виджеты корзины/избранного `.menu-widget-popup` (ширина 480px),
  `.cart-item`, `.wish-item`, `.cart-footer`.

Мобильная версия: в шапке остаётся только поиск, меню — прилеплено внизу.

### 5.2 Подвал (`resources/views/shop/footer.blade.php`)
Классы в [`_footer.scss`](../sass/frontend/_footer.scss): `.site-footer` (фон `$main-color`,
текст `rgba(#fff, 0.7)`), три колонки меню `$menus['footer_brand']`, `footer_catalog`, `footer_client`.

### 5.3 Карточка товара (`resources/views/shop/product/product-card.blade.php`)
Классы в [`widgets/_product_card.scss`](../sass/frontend/widgets/_product_card.scss):

- `.product-card` → `__media` (4/5, `$second-color`), `__link`, `__img`/`__img--hover`,
  `__badges`, `__badge` (`--discount`/`--new`/`--promotion`), `__wish`,
  `__original`, `__overlay`, `__sizes`, `__go`, `__body`, `__meta`,
  `__brand`, `__rating`, `__name`, `__price` (`__price-current`/`__price-old`).
- Бейджи: `.product-badge` (`--discount`/`--new`/`--promotion`/`--order`).

### 5.4 Страница товара (`resources/views/shop/product/view.blade.php`)
Классы в [`_product_view.scss`](../sass/frontend/_product_view.scss):

- Каркас `.product-view` → `__gallery` / `__info`.
- Галерея: `__media`, `__wish` (кнопка избранного поверх фото), слайдер `owl-carousel` с
  `#main-image-product` и `.slider-image-product` (обрабатываются в `resources/js/frontend/product.js`).
- Инфо: `__brand-row`, `__brand`, `__country` (пилюля), `__original` (выровнен вправо),
  `__name`, `__meta`, `__rating`, `__reviews`, `__code`, `__price` (`current/old/save`).
- Размеры: `.product-sizes` (`data-two-axes`), `.product-size-btn` (плитки, активная — тёмная),
  `.product-widths`/`.product-width-btn`. JS-хуки: `.product-size-btn`, `data-product-size-id`.
- Действия: `__actions`, `__add` (тёмная пилюля, `.in-cart` — акцент), `__wish-btn`.
- Тексты: `.product-duty`, `.product-perks` (4 блока `.product-perk`).
- Табы `.product-tabs` → `__nav`/`__btn`/`__panel`, панель характеристик `.product-specs`,
  доставка `.product-delivery-tab`.

### 5.5 Каталог (`resources/views/shop/product/index.blade.php`, `filter.blade.php`)
Классы в [`_filter.scss`](../sass/frontend/_filter.scss):

- Панель `.catalog-toolbar` → `__left` (кнопка `.catalog-toolbar__filter` + `__count`),
  `__right` (`.sort-label` + `.sort-select[data-sort-select]`).
  - Нижняя черта у панели: `border-bottom: 1px solid $gray; padding-bottom: 20px`.
  - Кнопка «Фильтры» видна только на мобильных, селект сортировки всегда.
- Фильтры `.filters` → `.filter-block` (`__title`, `__more`), `.filter-check`,
  `.price-range` (`__input`), `.buttons-filter` → `.filter-apply` (акцент) / `.filter-reset` (`$second-color`).
- «Показать больше» — `.is-hidden-more` + кнопка `[data-filter-more]` (JS в `index.blade.php`).
- Крошки `.breadcrumbs` (`__link`/`__sep`/`__current`) — в [`_element.scss`](../sass/frontend/_element.scss).
- Пагинация `.pagination .page-link` — в [`_components.scss`](../sass/frontend/_components.scss).

### 5.6 Кабинет (`resources/views/cabinet/`)
Классы в [`_components.scss`](../sass/frontend/_components.scss):

- Меню `.cabinet-nav` → `__list`/`__item`/`__link`, активный `.is-active`.
- Карточки `.cabinet-card`, заголовок `__title`.
- Поля `.cabinet-field` (`__label`/`__value`/`__edit`), `.cabinet-input`, `.cabinet-group`.
- Кнопки `.cabinet-btn` (`--outline`/`--accent`/`--ghost`), радио `.cabinet-radio`, заметка `.cabinet-note`.
- **Важно**: JS-хуки кабинета — `#personal-data`, `.edit-group`, `.data-view`, `#change-personal`,
  `#save-personal`, `#cancel-personal`, `#change-email`, `#save-email`, `#change-password`,
  `#save-password`, `#group-email`, `#group-password` (см. `resources/js/frontend/frontend.js`).

### 5.7 Оформление заказа (`resources/views/cabinet/order/create.blade.php`)
- Итог `.order-summary` (переиспользует `.cart-summary__row`), кнопка `.cart-btn--accent`.
- Список товаров `.order-card` → `__title`/`__items`, карточка `.order-list-item`.
- Форма `.order-summary__form`, textarea `.order-summary__textarea`.

### 5.8 Корзина (livewire `cabinet.cart.cart-page` / `cart-item`)
Классы в [`_components.scss`](../sass/frontend/_components.scss):

- `.cart-page-widget` → `__layout`/`__list`/`__aside`.
- `.cart-manage`, `.cart-check`, `.cart-btn` (`--accent`/`--ghost`/`--icon`/`--block`).
- `.cart-summary` (`__row`, `__row--total`, `__note`), `.cart-preorder`.
- `.cart-item` → `__check`/`__image`/`__info`/`__name`/`__badge`/`__cost`/`__control`,
  степпер `.cart-qty` (`__btn`/`__input`).
- JS-хуки: `#cart-trash`, `#button-to-order`, `#cart-count-products`, `#cart-full-amount`,
  `#cart-full-discount`, `#cart-amount-pay`, `#cart-preorder`, `.cartitem-sub`,
  `#full-cart-item-{id}`, `.checked-item`, `input[name=preorder]`.

### 5.9 Попапы (`resources/views/shop/pop-up/`, livewire)
- `.modal-content` — `$radius-tile`, без рамок; поля/кнопки модалок — `$radius-control`.
- Формы входа — `.auth` / `.auth-card` / `.auth-field` / `.auth-btn` (см. `_components.scss`).

### 5.10 Cookie-уведомление (`resources/js/frontend/cookie.js`, `_components.scss`)
- Контейнер `#cookie_notification`, разметка `.cookie__body`, `.cookie__text`, `.cookie__link`,
  кнопка `.cookie__accept` (акцентная). Тёмная плашка, `$radius-tile`, `box-shadow: $shadow-dropdown`.

---

## 6. Виджеты (`storage/app/views/widgets/`)

Виджеты рендерятся через `@include('widgets::<category>.<slug>')`. Доступны `$params` (массив
настроек) и `$widget` (id). Стили — `resources/sass/frontend/widgets/_*.scss`, импортируются
в [`_widgets.scss`](../sass/frontend/_widgets.scss).

### 6.1 `commerce/group_products`
Классы `.group-products-widget`:
- `__head` (заголовок + стрелки), `__top`, `__title`, `__description`.
- `__arrows` → `__arrow[data-dir]`.
- `__slider` (owl `widget-slider-products`), `__item`, `__progress` → `__progress-bar`.
- Стрелки и прогресс-полоса подключаются автоматически в `resources/js/frontend/sliders.js`
  (ищет ближайший `.group-products-widget`).
- Настройки слайдера: `data-items`, `data-items-mob`, `data-nav="false"`, `data-dots="false"`,
  `data-autoplay="false"`.
- Товары внутри — `.product-card`.

### 6.2 `content/promotion_card`
Две промо-карточки (красная/синяя), поле `image` — массив `{src, alt}`.

### 6.3 `commerce/brand_widget` (формат `brand_products`)
- Табы брендов, hero-панель (имя + `color` бренда с fallback `#0a0a0a`), фильтр категорий.
- Обогащение массива `items` с `format: brand_products` — в `WidgetDataEnricherService`.
- JS в `resources/js/frontend/brand_widget.js`.

### 6.4 `content/info_work`
Тёмный full-bleed блок, маршрут «Европа — Калининград — Россия», анимация.
Классы `.info-work-widget` и `widget--bg-main`.

### 6.5 `content/conditions`
4 карточки гарантий (`.conditions-*`), светлый блок.

### 6.6 `content/reviews`
Слайдер отзывов от края до края (фон `$second-color`), autoplay без зацикливания.
Классы `.reviews-widget`, стрелки, `resources/js/frontend/reviews.js`.

### 6.7 `content/faq`
Аккордеон `<details>/<summary>` + контакты (`.faq-widget`).

### 6.8 `form/subscription_email`
- `.subscription-widget` → `__box` (акцентный фон), `__grid`, `__title`, `__description`,
  `__form`, `input[type=email]`, `__button`, `__success`.
- Форма без `<form>`: контейнер `.feedback-form`, скрытое поле `name="form"`,
  `data-check="email"`, callback `#{$widget}-callback` (обработка в `resources/js/frontend/_feedback.js`).
- Поле email: `height/min-height: 56px`, `appearance: none` (фикс высоты на iOS/Safari).

### 6.9 `content/conditions` и прочие
Заголовки: `<h2>` для основного `title`/`title.main`, `<h3>` для заголовков внутри `items`.

---

## 7. Livewire-виджеты

- `livewire.header.cart` / `cart-mobile` / `wish` — используют `.counter`, `.menu-widget-popup`,
  `.cart-item`/`.wish-item` (стили в `_menu.scss`).
- `livewire.cabinet.cart.cart-page` / `cart-item` — см. 5.8.
- `livewire.cabinet.wish.wish-page` / `wish-item` — `.wish-item` (стили в `_components.scss`).

---

## 8. Памятка разработчику

1. Новые классы — BEM, на русском/латинице по смыслу (`catalog-toolbar`, `product-view`, `cart-item`).
2. Цвета и радиусы — только через переменные `$main-color`, `$second-color`, `$accent-color`,
   `$radius-*` (см. разделы 1–2). Не использовать `var(--bs-*)`, `$border-radius_12` и т.п.
3. JS-зависимые ID/классы (`#...`, `.edit-group`, `.data-view`, `.checked-item`, `.filter-open`,
   `.to-cart`, `.e-add`, `.product-size-btn`, `.cartitem-sub`) не переименовывать.
4. Слайдеры товаров — `owl-carousel widget-slider-products`; свои стрелки/прогресс — только внутри
   `.group-products-widget` (иначе не подхватятся `sliders.js`).
5. Сборка не обязательна при локальной разработке — dev-сервер Vite подхватывает изменения.
