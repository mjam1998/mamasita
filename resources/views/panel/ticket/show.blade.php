@extends('panel.layout.master')
@section('content')
<div class="panel-page panel-page--narrow py-3">
    <div class="panel-page__header">
        <div><h4 class="panel-page__title mb-1">{{ $ticket->title }}</h4><span class="text-muted">کد پیگیری: {{ $ticket->track_number }}</span></div>
        <span class="panel-status {{ $ticket->status === 'open' ? 'panel-status--open' : 'panel-status--closed' }}">{{ $ticket->status === 'open' ? 'باز' : 'بسته' }}</span>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="d-flex flex-column gap-3 mb-4">
        @foreach($ticket->messages as $message)
            <div class="panel-message {{ $message->user_id === auth()->id() ? 'panel-message--mine' : 'panel-message--other' }}">
                <div class="d-flex justify-content-between text-muted small mb-2"><strong>{{ $message->user?->first_name }} {{ $message->user?->last_name }}</strong><time>{{ jdate($message->created_at)->format('Y/m/d H:i') }}</time></div>
                <p class="panel-message__text">{{ $message->message }}</p>
                @if($message->attachment)<a class="d-inline-flex mt-2" href="{{ route($prefix.'.tickets.attachment', [$ticket, $message->attachment]) }}" target="_blank" rel="noopener"><i class="bi bi-paperclip ms-1"></i>دریافت پیوست</a>@endif
            </div>
        @endforeach
    </div>
    @if($ticket->status === 'open' && ! $ticket->is_locked)
        <form method="POST" enctype="multipart/form-data" action="{{ route($prefix.'.tickets.reply', $ticket) }}" class="panel-card panel-card__body">
            @csrf
            <label class="form-label">ارسال پاسخ</label><textarea name="message" class="form-control custom-input mb-3" rows="4" required>{{ old('message') }}</textarea>
            <div class="panel-form-actions"><input type="file" name="attachment" class="form-control custom-input" style="max-width:420px"><button class="btn btn-theme-primary"><i class="bi bi-send ms-1"></i>ارسال</button></div>
        </form>
    @else
        <div class="alert alert-secondary">این تیکت بسته است و امکان ارسال پاسخ ندارد.</div>
    @endif
</div>
@endsection
