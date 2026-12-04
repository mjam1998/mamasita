<?php

namespace App\Http\Controllers\User;

class TicketController extends \App\Http\Controllers\Panel\TicketController
{
    protected function prefix(): string { return 'user'; }
    protected function isMamaContext(): bool { return false; }
}
