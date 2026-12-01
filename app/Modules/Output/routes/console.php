<?php

use Illuminate\Support\Facades\Schedule;

// Выгрузка всех товаров в Google Merchant — раз в месяц, 2-го числа в 04:00.
Schedule::command('output:google-merchant')
    ->monthlyOn(28, '04:00');
