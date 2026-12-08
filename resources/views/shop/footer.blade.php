@php
    /** @var array<string, \App\Modules\Shop\Application\DTOs\Menu\MenuData> $menus */

    $footerColumns = [
        'footer_brand'   => 'Бренды',
        'footer_catalog' => 'Каталог',
        'footer_client'  => 'Покупателям',
    ];
@endphp

<footer id="footer" class="site-footer">
    <div class="container-xl">
        <div class="site-footer__grid">
            <div class="site-footer__about">
                <a class="site-footer__logo" href="{{ url('/') }}">
                    KÖNIG<span>SPORT</span>
                </a>

                <p class="site-footer__description">
                    Оригинальная брендовая одежда, обувь, аксессуары и спортивный инвентарь из Европы.
                    Официальное таможенное оформление в Калининграде, доставка по всей России.
                </p>

                <div class="site-footer__contacts">
                    <a class="site-footer__phone" href="tel:89994248818">8 (999) 424-88-18</a>
                    <a href="mailto:info@sport-shopper.ru">info@sport-shopper.ru</a>
                </div>

                <div class="site-footer__requisites">
                    ООО «Норди Хоум», ИНН 3906396090, КПП 390601001, ОГРН 1203900013602,
                    236023 Калининград, ул Советский проспект, 103А корпус 1
                </div>
            </div>

            @foreach($footerColumns as $key => $label)
                <div class="site-footer__col">
                    <h4 class="site-footer__title">
                        {{ isset($menus[$key]) ? $menus[$key]->name : $label }}
                    </h4>

                    @if(isset($menus[$key]))
                        <ul class="site-footer__menu">
                            @foreach($menus[$key]->items as $item)
                                <li><a href="{{ $item->url }}">{{ $item->name }}</a></li>
                            @endforeach
                        </ul>
                    @else
                        <ul class="site-footer__menu">
                            <li>Меню не найдено</li>
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="site-footer__bottom">
        <div class="container-xl">
            <div class="site-footer__bottom-row">
                <span>© {{ date('Y') }} KÖNIG SPORT. Калининград, Россия. Все товары оригинальные.</span>
                <span>Товарные знаки принадлежат их правообладателям.</span>
                <span>
                    Разработано
                    <a href="https://koenigs.ru" title="Разработка CRM и интернет-магазинов" target="_blank">Веб-студия Web39</a>
                </span>
            </div>

            <p class="site-footer__disclaimer">
                Предоставляемая информация носит информационный характер. Не является публичной офертой,
                определяемой положениями статьи 437 ГК РФ. Все права на публикуемые здесь материалы принадлежат
                ООО «Норди Хоум». При использовании материалов активная ссылка на сайт sport-shopper.ru обязательна.
            </p>
        </div>
    </div>
</footer>
