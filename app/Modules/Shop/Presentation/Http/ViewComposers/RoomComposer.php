<?php

namespace App\Modules\Shop\Presentation\Http\ViewComposers;

use App\Modules\Shop\Application\Queries\Room\GetRoomTreeQuery;
use Illuminate\View\View;

class RoomComposer
{
    public function __construct(
        private GetRoomTreeQuery $query
    ) {}

    public function compose(View $view): void
    {
        $view->with('roomTree', $this->query->execute());
    }
}
