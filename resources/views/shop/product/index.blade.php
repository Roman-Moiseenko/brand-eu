@php
    use App\Modules\Shop\Application\DTOs\Pages\ProductIndexPageData;
    /** @var ProductIndexPageData $pageData */

$from = ($pageData->paginator->currentPage - 1) * $pageData->paginator->perPage + 1;
$to = $from + $pageData->paginator->perPage - 1;
$total = $pageData->paginator->total;

$totalCount = $pageData->mainInfo->totalProducts;
$pluralFn = function (int $n): string {
    $n = abs($n) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) return 'товаров';
    if ($n1 > 1 && $n1 < 5) return 'товара';
    if ($n1 === 1) return 'товар';
    return 'товаров';
};
$countCaption = count_product($totalCount) . ' ' . $pluralFn((int) $totalCount);
@endphp
@extends('layouts.main')
@section('body', 'products')
@section('main', 'container-xl products-page')

@section('content')
    <div class="title-page">
        <div class="products-page-title">
                <h1>{{ $pageData->mainInfo->name }}</h1>
        </div>
        <div class="d-flex align-items-center justify-content-end gap-3">
            <div class="t-color_dark-gray f-z_14"><span>Найдено: {{ $countCaption }}</span></div>
            <label class="sort-label">Сортировка:</label>
            <select class="sort-select" data-sort-select>
                <option value="price-down" {{ $pageData->filters->sortOrder == 'price-down' ? 'selected' : '' }}>По убыванию цены</option>
                <option value="price-up" {{ $pageData->filters->sortOrder == 'price-up' ? 'selected' : '' }}>По возрастанию цены</option>
                <option value="name" {{ $pageData->filters->sortOrder == 'name' ? 'selected' : '' }}>По названию</option>
                <option value="rating" {{ $pageData->filters->sortOrder == 'rating' ? 'selected' : '' }}>По популярности</option>
            </select>
        </div>
    </div>
    <!-- Показать на мобиле -->
    <div Class="catalog-subcategories-mob">
        @foreach($pageData->mainInfo->children as $child)
                <a href="{{ $child->url }}">{{ $child->name }}</a>
        @endforeach
    </div>
    <form action="" method="GET">
        <div class="mobile-manager">
            <select class="sort-select" data-sort-select>
                <option value="price-down" {{ $pageData->filters->sortOrder == 'price-down' ? 'selected' : '' }}>По убыванию цены</option>
                <option value="price-up" {{ $pageData->filters->sortOrder == 'price-up' ? 'selected' : '' }}>По возрастанию цены</option>
                <option value="name" {{ $pageData->filters->sortOrder == 'name' ? 'selected' : '' }}>По названию</option>
                <option value="rating" {{ $pageData->filters->sortOrder == 'rating' ? 'selected' : '' }}>По популярности</option>
            </select>
            <div class="filter-open"><i class="fa-sharp fa-light fa-filter-list"></i> Фильтры</div>
        </div>
        <div class="products-page-content d-flex position-relative">
            @include('shop.product.filter',
                     [
                         'mainInfo' => $pageData->mainInfo,
                         'filters' => $pageData->filters,
                     ])
            <div class="list">
                <!-- Content Blocks (Widget) -->
                @foreach($pageData->blocks as $block)
                    @if($block->section == "top-content")
                        <div class="widget mt-4">
                            @include('widgets::' . $block->widget->category . '.' . $block->widget->slug,
                            [
                                'params' => $block->widget->params,
                                'widget' => $block->widget->id,
                            ])
                        </div>
                    @endif
                @endforeach

                @if(count($pageData->filters->tags) > 0)
                    <div class="box-card top-tags">
                        @foreach($pageData->filters->tags as $tag)
                            @if($pageData->filters->tagId == $tag->id)
                                <a href="{{ route('shop.category.view', [$pageData->mainInfo->slug]) }}"
                                   class="tag-filter active" data-tag-id="{{ $tag->id }}">{{ $tag->name }}</a>
                            @else
                                <a href="{{ route('shop.category.view', [$pageData->mainInfo->slug, 'tag_id' => $tag->id]) }}"
                                   class="tag-filter" data-tag-id="{{ $tag->id }}">{{ $tag->name }}</a>
                            @endif
                        @endforeach
                    </div>
                @endif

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
        if (clearFilter) {
            clearFilter.addEventListener('click', function () {
                window.location.href = window.location.href.split("?")[0];
            });
        }

        // Сортировка (select)
        document.querySelectorAll('[data-sort-select]').forEach(function (select) {
            select.addEventListener('change', function () {
                const url = new URL(window.location.href);
                if (select.value) {
                    url.searchParams.set('order', select.value);
                } else {
                    url.searchParams.delete('order');
                }
                window.location.href = url.toString();
            });
        });

        // «Показать больше» в фильтрах
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-filter-more]');
            if (!btn) return;
            const block = btn.closest('[data-filter-more-block]');
            if (!block) return;
            block.querySelectorAll('.is-hidden-more').forEach(function (el) {
                el.classList.remove('is-hidden-more');
            });
            btn.remove();
        });
    </script>

    <!-- Content Blocks (Widget) -->
    @foreach($pageData->blocks as $block)
        @if($block->section == "content")
            <div class="widget mt-4">
                @include('widgets::' . $block->widget->category . '.' . $block->widget->slug,
                [
                    'params' => $block->widget->params,
                    'widget' => $block->widget->id,
                ])
            </div>
        @endif
    @endforeach

    <script type="application/ld+json" class="schemantra.com">
        {!! json_encode($pageData->schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
    </script>
@endsection

@section('bottom-content')
    @foreach($pageData->blocks as $block)
        @if($block->section == "bottom-content")
            <div class="widget mt-4">
                @include('widgets::' . $block->widget->category . '.' . $block->widget->slug,
                [
                    'params' => $block->widget->params,
                    'widget' => $block->widget->id,
                ])
            </div>
        @endif
    @endforeach
@endsection
