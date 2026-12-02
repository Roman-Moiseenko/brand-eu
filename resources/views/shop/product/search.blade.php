@php
    use App\Modules\Shop\Application\DTOs\Search\ProductSearchPageData;
    /** @var ProductSearchPageData $pageData */
@endphp
@extends('layouts.main')
@section('body', 'products search')
@section('main', 'container-xl products-page')

@section('content')

    <div class="title-page">
        <div class="products-page-title">
                <h1>{{ $pageData->search }} </h1>
        </div>
        <div class="d-flex align-items-center justify-content-end">
            <div class="t-color_dark-gray m-r_5 f-z_14"><span>Найдено: {{ count_product($pageData->paginator->total) }} </span></div>
            <div class="order btn-group">
                <button type="button" class="dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    Сортировка
                </button>
                <div class="dropdown-menu">
                    <ul>
                        <li class="{{ $pageData->filters->sortOrder == 'price-down' ? 'active' : '' }}"
                            data-order="price-down">По убыванию цены
                        </li>
                        <li class="{{ $pageData->filters->sortOrder == 'price-up' ? 'active' : '' }}"
                            data-order="price-up">По возрастанию цены
                        </li>
                        <li class="{{ $pageData->filters->sortOrder == 'name' ? 'active' : '' }}" data-order="name">По
                            названию
                        </li>
                        <li class="{{ $pageData->filters->sortOrder == 'rating' ? 'active' : '' }}" data-order="rating">
                            По популярности
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <form action="" method="GET">
        <div class="mobile-manager">
            <div class="order btn-group">
                <button type="button" class="dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    Сортировка
                </button>
                <div class="dropdown-menu">
                    <ul>
                        <li class="{{ $pageData->filters->sortOrder == 'price-down' ? 'active' : '' }}"
                            data-order="price-down">По убыванию цены
                        </li>
                        <li class="{{ $pageData->filters->sortOrder == 'price-up' ? 'active' : '' }}"
                            data-order="price-up">По возрастанию цены
                        </li>
                        <li class="{{ $pageData->filters->sortOrder == 'name' ? 'active' : '' }}" data-order="name">По
                            названию
                        </li>
                        <li class="{{ $pageData->filters->sortOrder == 'rating' ? 'active' : '' }}" data-order="rating">
                            По популярности
                        </li>
                    </ul>
                </div>
            </div>
            <div class="filter-open"><i class="fa-sharp fa-light fa-filter-list"></i> Фильтры</div>
        </div>
        <div class="products-page-content d-flex position-relative">
            @include('shop.product.filter',
                     [
                         'mainInfo' => null,
                         'secondInfo' => null,
                         'filters' => $pageData->filters,
                     ])
            <div class="list">
                <div class="products">
                    <div class="row">
                        @foreach($pageData->products as $index => $product)
                            <div class="col-6 col-sm-4 col-lg-3 mb-5">
                                @include('shop.product.product-card', ['product' => $product, 'index' => $index])
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="products-page-list--bottom">
                    @include('shop.widgets.paginator', ['paginator' => $pageData->paginator])
                </div>

            </div>
        </div>
    </form>
    <div class="recommendation-block">

    </div>



    <script>
        let clearFilter = document.getElementById('clear-filter');
        clearFilter.addEventListener('click', function () {
            window.location.href = window.location.href.split("?")[0];
        });
    </script>

@endsection
