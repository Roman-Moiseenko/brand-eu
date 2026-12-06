<x-mail::message>
<x-mail::panel>
#Ваш заказ #{{ $order->number }} доставлен в службу доставки
</x-mail::panel>

## Информация по доставке

Сервис доставки: {{ $service }}

Трек-номер: {{ $track }}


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
| ----------- |:------------:|-------:|
@foreach($order->additions as $addition)
    | {{ $addition->addition->name }} | {{ price($addition->amount) }} | {{ $addition->comment }} |
@endforeach
@endcomponent

С уважением,<br>
{{ config('app.name') }}
</x-mail::message>
