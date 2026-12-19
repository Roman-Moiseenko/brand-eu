@php
    use App\Modules\Shop\Application\DTOs\Elements\UrlData;
    use App\Modules\Shop\Application\DTOs\Entities\CategoryRoomMainData;
    use App\Modules\Shop\Application\DTOs\Entities\CategoryRoomSecondData;
    use App\Modules\Shop\Application\DTOs\PageElements\FilterProductsData;
    /** @var FilterProductsData  $filters*/
    /** @var CategoryRoomSecondData $secondInfo */
    /** @var CategoryRoomMainData $mainInfo */
    /** @var UrlData $back */

@endphp
<div class="filters">
    <div class="mobile-close"><i class="fa-light fa-xmark"></i></div>

    <div class="filters__head">
        <span class="filters__title">Фильтры</span>
    </div>

    @if(!is_null($mainInfo) && (!is_null($mainInfo->back) || count($mainInfo->children)))
        <div class="filter-block">
            <div class="filter-block__title">Категории</div>
            <div class="filter-block__body">
                @if(!is_null($mainInfo->back))
                    <a href="{{ $mainInfo->back->url }}" class="filter-block__link">{{ $mainInfo->back->name }}</a>
                @endif
                @foreach($mainInfo->children as $child)
                    <a href="{{ $child->url }}" class="filter-block__link">{{ $child->name }}</a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="filter-block">
        <div class="filter-block__title">Цена, ₽</div>
        <div class="filter-block__body">
            <div class="price-range">
                <input class="price-range__input" type="number" name="price[]"
                       value="{{ $request['price'][0] ?? '' }}"
                       placeholder="от {{ $filters->minPrice }}"
                       min="{{ $filters->minPrice }}" max="{{ $filters->maxPrice }}"
                       autocomplete="off">
                <span class="price-range__sep">—</span>
                <input class="price-range__input" type="number" name="price[]"
                       value="{{ $request['price'][1] ?? '' }}"
                       placeholder="до {{ $filters->maxPrice }}"
                       min="{{ $filters->minPrice }}" max="{{ $filters->maxPrice }}"
                       autocomplete="off">
            </div>
        </div>
    </div>

    <div class="filter-block">
        <div class="filter-block__title">Акция</div>
        <div class="filter-block__body">
            <label class="filter-check">
                <input type="checkbox" name="discount" {{ isset($request['discount']) ? 'checked' : '' }}>
                <span>Только со скидкой</span>
            </label>
        </div>
    </div>

    @if(!empty($filters->brands))
        <div class="filter-block">
            <div class="filter-block__title">Бренд</div>
            <div class="filter-block__body">
                @foreach($filters->brands as $brand)
                    @php $checked = isset($request['brands']) && in_array($brand->id, $request['brands']); @endphp
                    <label class="filter-check filter-check--brand {{ $checked ? 'is-checked' : '' }}">
                        <input type="checkbox" name="brands[]" value="{{ $brand->id }}" {{ $checked ? 'checked' : '' }}>
                        @if(!empty($brand->image))
                            <img src="{{ $brand->image }}" alt="{{ $brand->name }}">
                        @endif
                        <span>{{ $brand->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    @if(!empty($filters->series))
        <div class="filter-block" data-filter-more-block>
            <div class="filter-block__title">Серия</div>
            <div class="filter-block__body">
                @foreach($filters->series as $index => $series)
                    @php $checked = isset($request['series']) && in_array($series->id, $request['series']); @endphp
                    <label class="filter-check {{ ($index >= 5 && !$checked) ? 'is-hidden-more' : '' }}">
                        <input type="checkbox" name="series[]" value="{{ $series->id }}" {{ $checked ? 'checked' : '' }}>
                        <span>{{ $series->name }}</span>
                    </label>
                @endforeach
                @if(count($filters->series) > 5)
                    <button class="filter-block__more" type="button" data-filter-more>Показать больше</button>
                @endif
            </div>
        </div>
    @endif

    @foreach($filters->attributes as $attribute)
        @if($attribute->isBool)
            <div class="filter-block">
                <div class="filter-block__title">{{ $attribute->name }}</div>
                <div class="filter-block__body">
                    <label class="filter-check">
                        <input type="checkbox" name="a_{{ $attribute->id }}" value="{{ $attribute->id }}"
                               {{ isset($request['a_' . $attribute->id]) ? 'checked' : '' }}>
                        <span>{{ $attribute->name }}</span>
                    </label>
                </div>
            </div>
        @endif

        @if($attribute->isNumeric)
            <div class="filter-block">
                <div class="filter-block__title">{{ $attribute->name }}</div>
                <div class="filter-block__body">
                    <div class="price-range">
                        <input class="price-range__input" type="number" name="a_{{ $attribute->id }}[]"
                               value="{{ $request['a_' . $attribute->id][0] ?? '' }}"
                               placeholder="от {{ $attribute->min }}"
                               min="{{ $attribute->min }}" max="{{ $attribute->max }}"
                               autocomplete="off">
                        <span class="price-range__sep">—</span>
                        <input class="price-range__input" type="number" name="a_{{ $attribute->id }}[]"
                               value="{{ $request['a_' . $attribute->id][1] ?? '' }}"
                               placeholder="до {{ $attribute->max }}"
                               min="{{ $attribute->min }}" max="{{ $attribute->max }}"
                               autocomplete="off">
                    </div>
                </div>
            </div>
        @endif

        @if($attribute->isVariant)
            <div class="filter-block" data-filter-more-block>
                <div class="filter-block__title">{{ $attribute->name }}</div>
                <div class="filter-block__body">
                    @foreach($attribute->variants as $index => $variant)
                        @php $checked = isset($request['a_' . $attribute->id]) && in_array($variant->id, $request['a_' . $attribute->id]); @endphp
                        <label class="filter-check {{ !empty($variant->image) ? 'filter-check--color' : '' }} {{ ($index >= 5 && !$checked) ? 'is-hidden-more' : '' }}">
                            <input type="checkbox" name="a_{{ $attribute->id }}[]" value="{{ $variant->id }}" {{ $checked ? 'checked' : '' }}>
                            @if(!empty($variant->image))
                                <img src="{{ $variant->image }}" alt="{{ $variant->name }}">
                            @endif
                            <span>{{ $variant->name }}</span>
                        </label>
                    @endforeach
                    @if(count($attribute->variants) > 5)
                        <button class="filter-block__more" type="button" data-filter-more>Показать больше</button>
                    @endif
                </div>
            </div>
        @endif
    @endforeach

    <div class="buttons-filter">
        <button class="filter-apply" type="submit">Применить</button>
        <button id="clear-filter" class="filter-reset" type="button">Сбросить</button>
    </div>

    <script>
        (function () {
            const filters = (document.currentScript && document.currentScript.closest('.filters'))
                || document.querySelector('.filters');
            const form = filters ? filters.closest('form') : null;
            if (!form) return;

            form.addEventListener('submit', function () {
                form.querySelectorAll('.price-range').forEach(function (range) {
                    const inputs = range.querySelectorAll('input[type="number"]');

                    const allEmpty = Array.prototype.every.call(inputs, function (input) {
                        return input.value.trim() === '';
                    });

                    // Пустой диапазон не должен попадать в GET-параметры.
                    // Если заполнена хотя бы одна граница — оставляем оба поля,
                    // чтобы сохранить позиции price[]/a_*[] на бэкенде.
                    if (allEmpty) {
                        inputs.forEach(function (input) {
                            input.disabled = true;
                        });
                    }
                });
            });
        })();
    </script>
</div>
