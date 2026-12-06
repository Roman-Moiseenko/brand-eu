<x-mail::message>
<x-mail::panel>
#Ваш заказ {{ $order->htmlNumDate() }}
</x-mail::panel>

## Информация по заказу


@component('mail::table')
| Товар | Цена | Цена со скидкой | Кол-во | Сумма |
| ----- |:----:|:---------------:|:------:| -----:|
@foreach($order->items as $item)
| {{ $item->product->name}} | {{ price($item->baseCost) }} | {{ price($item->sellCost) }} | {{ $item->quantity }} | {{ price($item->sellCost * $item->quantity) }} |
@endforeach
@endcomponent


## Услуги по заказу
@component('mail::table')
| Услуга | Сумма | Комментарий |
| ----------- |:------------:|:----------------:|-------:|
@foreach($order->additions as $addition)
| {{ $addition->addition->name }} | {{ price($addition->amount) }} | {{ $addition->comment }} |
@endforeach
@endcomponent

Общая сумма к оплате {{ $order->getTotalAmount() }}

@if(!is_null($link_payment))
Ссылка для быстрой оплаты <a href="{{ $link_payment }}">Оплата по СБП</a>
@endif

Внимание! Уточняйте сроки доставки товара до Вашего региона. Также, сроки могут увеличиться, если доставка идет под заказ с территории ЕС.
С уважением,<br>
{{ config('app.name') }}
</x-mail::message>
