<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

abstract class TicketController extends Controller
{
    abstract protected function prefix(): string;

    abstract protected function isMamaContext(): bool;

    public function index(Request $request)
    {
        return view('panel.ticket.index', ['prefix' => $this->prefix()]);
    }

    public function create()
    {
        return view('panel.ticket.create', ['prefix' => $this->prefix()]);
    }

    public function store(Request $request)
    {

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:255'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ], [
            'title.required' => 'وارد کردن عنوان الزامی است.',
            'title.string' => 'عنوان باید به‌صورت متن باشد.',
            'title.max' => 'عنوان نباید بیشتر از ۲۵۵ کاراکتر باشد.',

            'message.required' => 'وارد کردن متن پیام الزامی است.',
            'message.string' => 'متن پیام باید به‌صورت متن باشد.',
            'message.max' => 'متن پیام نباید بیشتر از ۲۵۵ کاراکتر باشد.',

            'attachment.file' => 'فایل پیوست معتبر نیست.',
            'attachment.max' => 'حجم فایل پیوست نباید بیشتر از ۵ مگابایت باشد.',
        ], [
            'title' => 'عنوان',
            'message' => 'متن پیام',
            'attachment' => 'فایل پیوست',
        ]);

        $user = auth()->user();
        $ticket = Ticket::create([
            'user_id' => $user->id,
            'track_number' => $this->trackingNumber(),
            'title' => $data['title'],
            'message' => $data['message'],
            'status' => 'open',
        ]);

        $attachment = $request->hasFile('attachment') ? $this->storeAttachment($request, $ticket) : null;
        $ticket->messages()->create([
            'user_id' => $user->id,
            'message' => $data['message'],
            'attachment' => $attachment,
        ]);

        return redirect()->route($this->prefix().'.tickets.show', $ticket)->with('success', 'تیکت شما ثبت شد.');
    }

    public function show(Request $request, Ticket $ticket)
    {
        abort_unless($this->queryFor($request)->whereKey($ticket->id)->exists(), 404);
        $ticket->load(['messages.user', 'user', 'mama']);
        $canReply = $ticket->status === 'open' && ! $ticket->is_locked
            && (! $this->isMamaContext() || (int) $ticket->mama_id === (int) $request->user()->id);

        return view('panel.ticket.show', ['ticket' => $ticket, 'prefix' => $this->prefix(), 'canReply' => $canReply]);
    }

    public function reply(Request $request, Ticket $ticket)
    {
        abort_unless($this->queryFor($request)->whereKey($ticket->id)->exists(), 404);
        abort_unless(! $this->isMamaContext() || (int) $ticket->mama_id === (int) $request->user()->id, 403, 'به تیکت‌های پشتیبانی فقط ادمین پاسخ می‌دهد.');
        abort_if($ticket->status === 'closed' || $ticket->is_locked, 403);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:10000'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ]);

        $ticket->messages()->create([
            'user_id' => auth()->user()->id,
            'message' => $data['message'],
            'attachment' => $request->hasFile('attachment') ? $this->storeAttachment($request, $ticket) : null,
        ]);

        return back()->with('success', 'پیام شما ارسال شد.');
    }

    public function attachment(Request $request, Ticket $ticket, string $filename)
    {
        abort_unless($this->queryFor($request)->whereKey($ticket->id)->exists(), 404);
        abort_unless($ticket->messages()->where('attachment', $filename)->exists(), 404);
        $path = 'tickets/attachments/'.$filename;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $filename, ['Cache-Control' => 'private, no-store']);
    }

    protected function queryFor(Request $request)
    {
        $query = Ticket::query();
        if ($request->user()->hasRole('super-admin')) {
            return $query;
        }

        if ($this->isMamaContext()) {
            return $query->where(function ($tickets) use ($request) {
                $tickets->where(function ($support) use ($request) {
                    $support->where('user_id', $request->user()->id)->whereNull('mama_id');
                })->orWhere('mama_id', $request->user()->id);
            });
        }

        return $query->where(function ($tickets) use ($request) {
            $tickets->where('user_id', $request->user()->id);
        });
    }

    private function trackingNumber(): string
    {
        do {
            $tracking = Str::upper(Str::random(10));
        } while (Ticket::where('track_number', $tracking)->exists());

        return $tracking;
    }

    private function storeAttachment(Request $request, Ticket $ticket): string
    {
        abort_unless(auth()->user()->hasRole('super-admin') || $ticket->user_id === auth()->user()->id, 403);
        $extension = strtolower($request->file('attachment')->extension());
        $filename = 'ticket_'.$ticket->id.'_'.Str::uuid().'.'.$extension;
        $request->file('attachment')->storeAs('tickets/attachments', $filename, 'local');

        return $filename;
    }
}
