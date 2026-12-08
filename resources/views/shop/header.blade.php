@php
    /** @var App\Modules\Shop\Application\DTOs\Menu\MenuData[] $menus */
    /** @var App\Modules\Shop\Application\DTOs\Menu\ContactData[] $contacts */
@endphp

<header class="site-header">
    {{-- ПК-навигация --}}
    <nav class="menu-bottom">
        <div class="menu-container container-xl">
            <a class="navbar-brand hide-mobile" href="{{ url('/') }}">
                KÖNIG<span>SPORT</span>
            </a>

            <ul class="menu-bottom-catalog hide-mobile">
                @foreach($categoryTree as $category)
                    @include('shop.widgets.header.menu-item', ['category' => $category])
                @endforeach
            </ul>

            <div class="menu-bottom-search flex-grow-1">
                @include('shop.widgets.header.search')
            </div>

            <div class="menu-bottom-profile hide-mobile">
                @client
                    <a class="menu-bottom-profile__item" href="{{ route('cabinet.view') }}" aria-label="Кабинет">
                        <i class="fa-light fa-user-vneck"></i>
                    </a>
                @else
                    <a id="login" class="menu-bottom-profile__item" href="#"
                       data-bs-toggle="modal" data-bs-target="#login-popup" aria-label="Войти">
                        <i class="fa-light fa-user-vneck"></i>
                    </a>
                @endclient

                <livewire:header.wish/>
                <livewire:header.cart :client-id="$client?->id ?? null"/>
            </div>
        </div>
    </nav>

    {{-- Мобильная нижняя навигация --}}
    <nav class="menu-mobile">
        <ul class="menu-list">
            <li class="menu-item">
                <a href="{{ route('shop.home') }}" class="menu-mobile__link">
                    <i class="fa-light fa-house"></i>
                    <span>Главная</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="{{ route('shop.category.index') }}" class="menu-mobile__link">
                    <i class="fa-light fa-folder-magnifying-glass"></i>
                    <span>Каталог</span>
                </a>
            </li>
            <li class="menu-item">
                <livewire:header.cart-mobile/>
            </li>
            <li class="menu-item">
                <a href="{{ route('shop.brand.index') }}" class="menu-mobile__link">
                    <i class="fa-light fa-trademark"></i>
                    <span>Бренды</span>
                </a>
            </li>

            @client
                <li class="menu-item">
                    <a class="menu-mobile__link" href="{{ route('cabinet.view') }}">
                        <i class="fa-light fa-user-vneck"></i>
                        <span>Кабинет</span>
                    </a>
                </li>
            @else
                <li class="menu-item">
                    <a id="login" class="menu-mobile__link" href="#" data-bs-toggle="modal"
                       data-bs-target="#login-popup">
                        <i class="fa-light fa-user-vneck"></i>
                        <span>Войти</span>
                    </a>
                </li>
            @endclient
        </ul>
    </nav>
</header>
