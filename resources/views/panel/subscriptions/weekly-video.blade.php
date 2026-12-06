@extends('panel.layout.master')

@section('content')
<div class="panel-page py-3">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="panel-page__header">
        <h4 class="panel-page__title"><i class="bi bi-play-circle ms-2"></i>جزئیات ویدیوی هفتگی</h4>
        <a href="{{ route('user.subscriptions.show', ['type' => 'monthly', 'subscription' => $monthly->id]) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-right ms-1"></i>بازگشت به اشتراک</a>
    </div>

    <div class="panel-card mb-4"><div class="panel-card__body">
        <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
            <div><div class="small text-muted">عنوان ویدیو</div><h5 class="mb-0">{{ $weeklyVideo->video?->title ?? 'ویدیو در دسترس نیست' }}</h5></div>
            <span id="video-seen-badge" class="badge {{ $weeklyVideo->is_seen ? 'bg-success' : 'bg-light text-dark border' }} align-self-start">{{ $weeklyVideo->is_seen ? 'مشاهده شده' : 'مشاهده نشده' }}</span>
            <div><div class="small text-muted">تاریخ انتشار</div><strong>{{ $weeklyVideo->show_date ? \Morilog\Jalali\Jalalian::fromDateTime($weeklyVideo->show_date)->format('Y/m/d') : '—' }}</strong></div>
        </div>
        @if($weeklyVideo->video)
            <video width="640" height="360" class="weekly-subscription-video rounded" controls preload="metadata" data-seen-url="{{ route('user.subscriptions.weekly-videos.seen', $weeklyVideo) }}" data-seen="{{ $weeklyVideo->is_seen ? '1' : '0' }}">
                <source src="{{ route('user.subscriptions.weekly-videos.stream', $weeklyVideo) }}">
                مرورگر شما پخش ویدیو را پشتیبانی نمی‌کند.
            </video>
        @else
            <div class="alert alert-warning mb-0">فایل این ویدیو هنوز در دسترس نیست.</div>
        @endif
    </div></div>

    <div class="panel-card"><div class="panel-card__body">
        <h5 class="mb-3">امتیاز و نظر شما</h5>
        @if($weeklyVideo->rate !== null || filled($weeklyVideo->user_comment))
            <div class="rounded bg-light p-3">
                <div class="mb-2"><span class="text-muted">امتیاز:</span> {{ $weeklyVideo->rate ?? 'ثبت نشده' }} از ۵</div>
                <div><span class="text-muted">نظر:</span> {{ filled($weeklyVideo->user_comment) ? $weeklyVideo->user_comment : 'نظری ثبت نشده است.' }}</div>
                <small class="text-muted d-block mt-2">بازخورد ثبت‌شده قابل ویرایش نیست.</small>
            </div>
        @else
            <form method="POST" action="{{ route('user.subscriptions.weekly-videos.feedback', $weeklyVideo) }}">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-4"><label class="form-label">امتیاز ویدیو <span class="text-danger">*</span></label><select required name="rate" class="form-select custom-select"><option value="">انتخاب امتیاز</option>@for($rating = 1; $rating <= 5; $rating++)<option value="{{ $rating }}">{{ $rating }} از ۵</option>@endfor</select></div>
                    <div class="col-12 col-md-6"><label class="form-label">نظر شما</label><textarea name="user_comment" class="form-control custom-input" rows="2" maxlength="2000" placeholder="نظر درباره ویدیو"></textarea></div>
                    <div class="col-12 col-md-2"><button class="btn btn-theme-primary w-100">ثبت نهایی</button></div>
                </div>
            </form>
        @endif
    </div></div>
</div>
<style>
    .weekly-subscription-video { display: block; width: 100%; max-width: 640px; height: auto; max-height: 360px; aspect-ratio: 16 / 9; object-fit: contain; background: #111; margin-inline: auto; }
</style>
@push('scripts')
<script>
    const weeklyVideo = document.querySelector('.weekly-subscription-video[data-seen="0"]');
    if (weeklyVideo) {
        weeklyVideo.addEventListener('ended', async () => {
            if (weeklyVideo.dataset.seen === '1') return;
            const response = await fetch(weeklyVideo.dataset.seenUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (response.ok) {
                weeklyVideo.dataset.seen = '1';
                const badge = document.getElementById('video-seen-badge');
                badge.textContent = 'مشاهده شده';
                badge.className = 'badge bg-success align-self-start';
            }
        });
    }
</script>
@endpush
@endsection
