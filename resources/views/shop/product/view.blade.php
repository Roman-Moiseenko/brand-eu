@php
    /** @var \App\Modules\Shop\Application\DTOs\Pages\ProductViewPageData $pageData */

    $product = $pageData->product;
    $galleryItems = [];
    foreach ($product->images as $img) {
        $galleryItems[] = [
            'src' => $img->full,
            'caption' => $img->alt ?? '',
        ];
    }

    $discountPercent = null;
    if ($product->promotion->has && $product->promotion->showDiscount && $product->price > 0) {
        $discountPercent = (int) ceil(($product->price - $product->promotion->price) / $product->price * 100);
    }

    $currentPrice = $product->promotion->has ? $product->promotion->price : $product->price;
    $oldPrice = $product->promotion->has
        ? $product->price
        : ($product->price_previous > 0 && $product->price_previous > $product->price ? $product->price_previous : null);
@endphp

@extends('layouts.main')
@section('body', 'product')
@section('main', 'container-xl product-page')
@section('bottom-class', '')

@section('content')
    <span class="e-detail" data-product="{{ $product->id }}"></span>

    <div class="product-view">
        {{-- Галерея --}}
        <div class="product-view__gallery">
            <div class="product-view__media">
                @if(!empty($product->images))
                    <img id="main-image-product" src="{{ $product->images[0]->src }}"
                         alt="{{ $product->images[0]->alt }}"
                         style="width: 100%; cursor: pointer" data-index="0">

                    <div class="product-badges">
                        @if($product->onlyOnOrder)
                            <span class="product-badge product-badge--order">Только под заказ</span>
                        @endif

                        @if($product->isNew)
                            <span class="product-badge product-badge--new">NEW</span>
                        @endif

                        @if($discountPercent !== null && $discountPercent > 0)
                            <span class="product-badge product-badge--discount">−{{ $discountPercent }}%</span>
                        @elseif($product->promotion->has && $product->promotion->showTag)
                            <span class="product-badge product-badge--promotion">{{ $product->promotion->text }}</span>
                        @endif
                    </div>

                    <div class="product-view__wish">
                        @include('shop.widgets.wish-button', [
                            'product_id' => $product->id,
                            'is_wish' => $product->isWish,
                        ])
                    </div>
                @endif
            </div>

            <div class="slider-images-product owl-carousel owl-theme p-3" data-responsive="[3,6,9]">
                @foreach($product->images as $index => $photo)
                    <img src="{{ $photo->list }}" data-image="{{ $photo->src }}"
                         class="slider-image-product" alt="{{ $photo->alt }}" data-index="{{ $index }}">
                @endforeach
            </div>
        </div>

        {{-- Информация --}}
        <div class="product-view__info">
            <div class="product-view__brand-row">
                @if(!empty($product->brandName))
                    <a class="product-view__brand" href="{{ route('shop.brand.view', $product->brandSlug) }}">{{ $product->brandName }}</a>
                @endif

                @if(!empty($product->brandCountry))
                    <span class="product-view__country">{{ $product->brandCountry }}</span>
                @endif

                <span class="product-view__original">
                    <span class="product-view__original-dot"></span>Оригинал
                </span>
            </div>

            <h1 class="product-view__name">{{ $product->name }}</h1>

            <div class="product-view__meta">
                @if($product->rating > 0)
                    <span class="product-view__rating">
                        <i class="fa-solid fa-star"></i>
                        <span>{{ number_format($product->rating, 1) }}</span>
                    </span>
                    <span class="product-view__reviews">{{ $product->count_reviews }} отзывов</span>
                @endif
                <span class="product-view__code">Артикул: {{ $product->code }}</span>
            </div>

            <div class="product-view__price">
                <span class="product-view__price-current {{ $discountPercent ? 'is-discount' : '' }}">{{ price($currentPrice) }}</span>
                @if($oldPrice)
                    <span class="product-view__price-old">{{ price($oldPrice) }}</span>
                    @if($product->promotion->has)
                        <span class="product-view__price-save">Экономия {{ price($oldPrice - $currentPrice) }}</span>
                    @endif
                @endif
            </div>

            {{-- Размеры --}}
            @if(!empty($product->sizes))
                <div class="product-view__sizes">
                    <div class="product-sizes-head">
                        <span class="product-sizes-title">Размер</span>
                        <a class="product-size-guide" href="/page/razmery#razmery-brenda-{{ $product->brandSlug }}">Как выбрать размер</a>
                    </div>

                    <div class="product-sizes" data-two-axes="{{ $product->twoAxes ? '1' : '0' }}">
                        <div class="product-sizes-error" style="display: none;">Пожалуйста выберите размер</div>

                        @if(!$product->twoAxes)
                            <div class="product-sizes-list">
                                @foreach($product->sizes as $size)
                                    <button type="button" class="product-size-btn"
                                            data-product-size-id="{{ $size->productSizeId }}">{{ $size->value }}</button>
                                @endforeach
                            </div>
                        @else
                            @foreach($product->sizes as $width)
                                <div class="product-sizes-list" data-width-value="{{ $width->value }}">
                                    @foreach($width->items as $size)
                                        <button type="button" class="product-size-btn"
                                                data-product-size-id="{{ $size->productSizeId }}">{{ $size->value }}</button>
                                    @endforeach
                                </div>
                            @endforeach
                            <div class="product-widths">
                                @foreach($product->sizes as $width)
                                    <button type="button" class="product-width-btn"
                                            data-width-value="{{ $width->value }}">
                                        {{ $width->label && $width->label !== $width->value ? $width->label . ' (' . $width->value . ')' : $width->value }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Действия --}}
            <div class="product-view__actions">
                @if($product->isSale)
                    <button class="to-cart product-view__add e-add{{ $product->inCart ? ' in-cart' : '' }}"
                            data-product="{{ $product->id }}" data-options="{{ '' }}">
                        <i class="fa-light fa-cart-shopping"></i>
                        {{ $product->inCart ? 'В корзине' : 'Добавить в корзину' }}
                    </button>
                @else
                    <button type="button" class="product-view__add product-view__add--disabled" disabled>Снят с продажи</button>
                @endif

                <div class="product-view__wish-btn">
                    @include('shop.widgets.wish-button', [
                        'product_id' => $product->id,
                        'is_wish' => $product->isWish,
                    ])
                </div>
            </div>

            <div class="product-duty">Все пошлины включены в цену</div>

            {{-- Преимущества --}}
            <div class="product-perks">
                <div class="product-perk">
                    <i class="fa-light fa-shield-check"></i>
                    <div>
                        <div class="product-perk__title">100% оригинал</div>
                        <div class="product-perk__text">Проверка серийного номера</div>
                    </div>
                </div>
                <div class="product-perk">
                    <i class="fa-light fa-truck"></i>
                    <div>
                        <div class="product-perk__title">Доставка по РФ</div>
                        <div class="product-perk__text">От 3 дней, от 10 000 ₽ — бесплатно</div>
                    </div>
                </div>
                <div class="product-perk">
                    <i class="fa-light fa-file-lines"></i>
                    <div>
                        <div class="product-perk__title">Документы</div>
                        <div class="product-perk__text">ГТД и чек европейского магазина</div>
                    </div>
                </div>
                <div class="product-perk">
                    <i class="fa-light fa-rotate-left"></i>
                    <div>
                        <div class="product-perk__title">Возврат 7 дней</div>
                        <div class="product-perk__text">Обмен размера без проблем</div>
                    </div>
                </div>
            </div>

            {{-- Табы --}}
            <div class="product-tabs">
                <div class="product-tabs__nav">
                    <button class="product-tabs__btn is-active" type="button" data-tab="desc">Описание</button>
                    <button class="product-tabs__btn" type="button" data-tab="specs">Характеристики</button>
                    <button class="product-tabs__btn" type="button" data-tab="delivery">Доставка и оплата</button>
                </div>

                <div class="product-tabs__panel is-active" data-panel="desc">
                    @if(!empty($product->short))
                        <p>{!! $product->short !!}</p>
                    @endif
                    <p>{!! $product->description !!}</p>
                </div>

                <div class="product-tabs__panel" data-panel="specs">
                    <dl class="product-specs">
                        <div class="product-specs__row">
                            <dt>Бренд</dt>
                            <dd>{{ $product->brandName }}</dd>
                        </div>
                        <div class="product-specs__row">
                            <dt>Модель</dt>
                            <dd>{{ $product->name }}</dd>
                        </div>
                        @if(!empty($product->categoryName))
                            <div class="product-specs__row">
                                <dt>Категория</dt>
                                <dd>{{ $product->categoryName }}</dd>
                            </div>
                        @endif
                        <div class="product-specs__row">
                            <dt>Артикул магазина</dt>
                            <dd>{{ $product->code }}</dd>
                        </div>
                        @if(!empty($product->sizes))
                            <div class="product-specs__row">
                                <dt>Доступные размеры</dt>
                                <dd>
                                    @foreach($product->sizes as $size)
                                        @if($product->twoAxes)
                                            @foreach($size->items as $sub)
                                                {{ $sub->value }}@if(!$loop->parent->last || !$loop->last),@endif
                                            @endforeach
                                        @else
                                            {{ $size->value }}@if(!$loop->last),@endif
                                        @endif
                                    @endforeach
                                </dd>
                            </div>
                        @endif

                        @if(!empty($pageData->attributes))
                            @foreach($pageData->attributes as $group => $groupAttributes)
                                @foreach($groupAttributes as $attr)
                                    <div class="product-specs__row">
                                        <dt>{{ $attr['name'] }}</dt>
                                        <dd>{{ $attr['value'] }}</dd>
                                    </div>
                                @endforeach
                            @endforeach
                        @endif
                    </dl>
                </div>

                <div class="product-tabs__panel" data-panel="delivery">
                    <div class="product-delivery-tab">
                        <div>
                            <h4>Доставка</h4>
                            <ul>
                                <li>Москва и Санкт-Петербург — 5–7 рабочих дня</li>
                                <li>Другие регионы России — 6–18 рабочих дней</li>
                                <li>СДЭК, Почта России, курьер до двери</li>
                                <li>Бесплатно до г. Калининград</li>
                            </ul>
                        </div>
                        <div>
                            <h4>Оплата</h4>
                            <ul>
                                <li>Банковская карта (Visa, Mastercard, МИР)</li>
                                <li>СБП (* еще не подключено)</li>
                                <li>Оплата по счету</li>
                            </ul>
                        </div>
                        <div class="product-delivery-tab__note">
                            <b>Важно:</b> все таможенные пошлины и налоги уже включены в стоимость товара. Вы платите ровно ту цену, которая указана на сайте. Доставка оплачивается отдельно.
                        </div>
                    </div>
                </div>
            </div>

            @include('shop.product.__modification', [
                'modification' => $pageData->modification,
                'current_id' => $product->id,
            ])
        </div>
    </div>

    @include('shop.product.__related', ['related' => $pageData->related])

    @include('shop.product._bonus', ['bonus' => $pageData->bonus])

    @include('shop.product._series', ['series' => $pageData->series])

    @include('shop.product._equivalent', ['equivalents' => $pageData->equivalents])

    @include('shop.product._reviews', ['reviews' => $pageData->reviews])

    <script type="application/ld+json" class="schemantra.com">
        {!! json_encode($pageData->schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
    </script>

    {{-- Передаём данные из PHP в JavaScript --}}
    <script>
        window.productGalleryData = @json($galleryItems);

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-tab]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var wrapper = btn.closest('.product-tabs');
                    wrapper.querySelectorAll('[data-tab]').forEach(function (b) { b.classList.remove('is-active'); });
                    wrapper.querySelectorAll('[data-panel]').forEach(function (p) { p.classList.remove('is-active'); });
                    btn.classList.add('is-active');
                    var panel = wrapper.querySelector('[data-panel="' + btn.getAttribute('data-tab') + '"]');
                    if (panel) { panel.classList.add('is-active'); }
                });
            });
        });
    </script>

    {{-- Подключаем наш отдельный JS-файл --}}
    @vite('resources/js/frontend/product.js')

@endsection

@section('bottom-content')

@endsection
