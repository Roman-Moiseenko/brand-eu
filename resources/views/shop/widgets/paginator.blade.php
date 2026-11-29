@php
    use App\Modules\Shop\Application\DTOs\PageElements\PaginatorData;
        /** @var PaginatorData $paginator */
@endphp

@if ($paginator->hasPages)
    <div class="d-flex justify-content-center mt-4 mb-4">
        <nav class="w-full sm:w-auto sm:mr-auto">
            <ul class="pagination">
                @if ($paginator->onFirstPage)
                    <!--li class="page-item disabled">
                        <span class="page-link">
                            <i class="fa-light fa-chevrons-left"></i>
                        </span>
                    </li-->
                    <li class="page-item disabled" aria-disabled="true">
                        <span class="page-link"><i class="fa-light fa-chevron-left"></i></span>
                    </li>
                @else
                    <!--li class="page-item">
                        <a class="page-link" href="{{ $paginator->url[1] }}" aria-label="На первую страницу">
                            <i class="fa-light fa-chevrons-left"></i>
                        </a>
                    </li-->
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->previousPageUrl }}"
                           aria-label="На предыдущую страницу">
                            <i class="fa-light fa-chevron-left"></i>
                        </a>
                    </li>
                @endif
                {{-- Pagination Elements --}}
                @foreach ($paginator->elements as $element)
                    {{-- "Three Dots" Separator --}}
                    @if (is_string($element))
                        <li class="page-item disabled" aria-disabled="true"><span
                                class="page-link">{{ $element }}</span></li>
                    @endif
                    {{-- Array Of Links --}}
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage)
                                <li class="page-item active" aria-current="page">
                                    <span class="page-link">{{ $page }}</span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link" href="{{ $url }}" aria-label="Перейти на страницу {{ $page }}">{{ $page }}</a>
                                </li>
                            @endif
                        @endforeach
                    @endif
                @endforeach
                @if ($paginator->hasMorePages)
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->nextPageUrl }}" aria-label="На следующую страницу">
                            <i class="fa-light fa-chevron-right"></i>
                        </a>
                    </li>
                    <!--li class="page-item">
                        <a class="page-link" href="{{ $paginator->url[$paginator->lastPage] }}"
                           aria-label="На последнюю страницу">
                            <i class="fa-light fa-chevrons-right"></i>
                        </a>
                    </li-->
                @else
                    <li class="page-item disabled" aria-disabled="true">
                        <span class="page-link" aria-hidden="true">
                            <i class="fa-light fa-chevron-right"></i>
                        </span>
                    </li>
                    <!--li class="page-item disabled" aria-disabled="true">
                        <span class="page-link" aria-hidden="true">
                            <i class="fa-light fa-chevrons-right"></i>
                        </span>
                    </li-->
                @endif
            </ul>
        </nav>
    </div>

@endif
