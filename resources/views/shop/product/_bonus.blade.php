@if(!empty($bonus))
    <section class="group-products-widget view-bonus">
        <div class="group-products-widget__head">
            <div class="group-products-widget__head-text">
                <h2 class="group-products-widget__title" id="bonus">Выгодная покупка</h2>
            </div>

            <div class="group-products-widget__arrows">
                <button class="group-products-widget__arrow" type="button" data-dir="prev" aria-label="Назад">
                    <i class="fa-light fa-arrow-left"></i>
                </button>
                <button class="group-products-widget__arrow" type="button" data-dir="next" aria-label="Вперёд">
                    <i class="fa-light fa-arrow-right"></i>
                </button>
            </div>
        </div>

        <div class="owl-carousel owl-theme widget-slider-products group-products-widget__slider"
             data-items="4"
             data-items-mob="2"
             data-nav="false"
             data-dots="false"
             data-autoplay="false">

            @foreach($bonus as $_product)
                <div class="group-products-widget__item">
                    <article class="product-card">
                        <div class="product-card__media">
                            <a class="product-card__link" href="{{ route('shop.product.view', $_product['slug']) }}">
                                <img class="product-card__img" src="{{ $_product['image']['src'] }}" alt="{{ $_product['name'] }}">
                            </a>

                            <div class="product-card__overlay">
                                <a class="product-card__go" href="{{ route('shop.product.view', $_product['slug']) }}">Перейти</a>
                            </div>
                        </div>

                        <div class="product-card__body">
                            <h3 class="product-card__name">
                                <a href="{{ route('shop.product.view', $_product['slug']) }}">{{ $_product['name'] }}</a>
                            </h3>

                            <div class="product-card__price">
                                <span class="product-card__price-current">{{ price($_product['discount']) }}</span>
                                <span class="product-card__price-old">{{ price($_product['price']) }}</span>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="group-products-widget__progress">
            <div class="group-products-widget__progress-bar"></div>
        </div>

        <div class="view-bonus__note">
            * Бонусная покупка работает при условии одинакового количества основного и бонусного товара в корзине.
        </div>
    </section>
@endif
