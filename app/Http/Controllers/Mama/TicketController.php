<?php

namespace App\Http\Controllers\Mama;

class TicketController extends \App\Http\Controllers\Panel\TicketController
{
    protected function prefix(): string { return 'mama'; }
    protected function isMamaContext(): bool { return true; }
}
