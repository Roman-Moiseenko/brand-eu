@unless ($breadcrumbs->isEmpty())
    <nav aria-label="breadcrumb" class="breadcrumbs">
        @foreach ($breadcrumbs as $index => $breadcrumb)
            @if ($breadcrumb->url && !$loop->last)
                <a class="breadcrumbs__link"
                   href="{{ $breadcrumb->url }}"
                   @if($breadcrumb->title == '<i class="fa-light fa-house"></i>') aria-label="Главная" @endif
                >{!! $breadcrumb->title !!}</a>
                <span class="breadcrumbs__sep">/</span>
            @else
                <span class="breadcrumbs__current">{!! $breadcrumb->title !!}</span>
            @endif
        @endforeach
    </nav>
    {!! isset($schema) ? $schema->BreadCrumbs($breadcrumbs) : '' !!}
@endunless
