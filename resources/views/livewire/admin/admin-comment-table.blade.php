<div>
    @if(session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <span>{{ session('success') }}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @php
        $typeLabels = [
            \App\Models\Course::class => 'دوره آموزشی',
            \App\Models\Blog::class => 'مقاله وبلاگ',
            \App\Models\MamaInformation::class => 'ماما',
            \App\Models\MamaType::class => 'ماما (حوزه فعالیت)',
        ];
    @endphp

    {{-- باکس فیلترها --}}
    <div class="card mb-4 border-0 shadow-sm p-3">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted">جستجو</label>
                <input type="text" wire:model.defer="searchInput" class="form-control custom-input"
                       placeholder="متن نظر یا نام کاربر...">
            </div>

            <div class="col-12 col-md-3">
                <label class="form-label small text-muted">وضعیت</label>
                <select wire:model.defer="statusInput" class="form-select custom-input">
                    <option value="">همه وضعیت‌ها</option>
                    <option value="0">در انتظار تایید</option>
                    <option value="1">تایید شده</option>
                    <option value="2">رد شده</option>
                </select>
            </div>

            <div class="col-12 col-md-3">
                <label class="form-label small text-muted">نوع</label>
                <select wire:model.defer="typeInput" class="form-select custom-input">
                    <option value="">همه</option>
                    @foreach($typeLabels as $typeClass => $typeLabel)
                        <option value="{{ $typeClass }}">{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-2 d-flex gap-1">
                <button wire:click="applySearch" class="btn btn-theme-primary flex-grow-1">
                    <i class="bi bi-search"></i>
                </button>
                <button wire:click="resetFilters" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- جدول --}}
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
            <tr>
                <th class="text-center">کاربر</th>
                <th class="text-center">مرجع</th>
                <th class="text-center">امتیاز</th>
                <th class="text-center">متن نظر</th>
                <th class="text-center">وضعیت</th>
                <th class="text-center">تاریخ</th>
                <th class="text-center">عملیات</th>
            </tr>
            </thead>
            <tbody>
            @forelse($comments as $comment)
                <tr>
                    <td class="text-center fw-medium">

                        <div class="fw-bold">  {{ trim(($comment->user->first_name ?? '').' '.($comment->user->last_name ?? '')) ?: 'کاربر' }}</div>
                        <small class="text-muted d-block" dir="ltr">{{ $comment->user->mobile }}</small>
                    </td>

                    <td class="text-center">
                        <span class="d-block small text-muted">{{ $typeLabels[$comment->commentable_type] ?? 'سایر' }}</span>
                        @if($comment->commentable_type === \App\Models\Course::class && $comment->commentable)
                            <a href="{{ route('front.courses.show', $comment->commentable->slug) }}"
                               target="_blank" rel="noopener" class="text-decoration-none">
                                {{ \Illuminate\Support\Str::limit($comment->commentable->name, 25) }}
                            </a>
                        @elseif($comment->commentable_type === \App\Models\Blog::class && $comment->commentable)
                            <a href="{{ route('front.blogs.show', $comment->commentable->slug) }}"
                               target="_blank" rel="noopener" class="text-decoration-none">
                                {{ \Illuminate\Support\Str::limit($comment->commentable->title, 25) }}
                            </a>
                        @elseif($comment->commentable_type === \App\Models\MamaInformation::class && $comment->commentable)
                            <span>
                                {{ trim(($comment->commentable->user->first_name ?? '').' '.($comment->commentable->user->last_name ?? '')) ?: '—' }}
                            </span>
                        @elseif($comment->commentable_type === \App\Models\MamaType::class && $comment->commentable)
                            @php
                                $mamaTypeUser = $comment->commentable->user;
                                $mamaTypeName = trim(($mamaTypeUser->first_name ?? '').' '.($mamaTypeUser->last_name ?? '')) ?: '—';
                            @endphp
                            <span class="d-block small text-muted">{{ $comment->commentable->type?->label() }}</span>
                            @if($comment->commentable->type === \App\Enums\MamaFiled::OnlineVisit)
                                <a href="{{ route('front.online-visits.show', $comment->commentable) }}"
                                   target="_blank" rel="noopener" class="text-decoration-none">
                                    {{ $mamaTypeName }}
                                </a>
                            @elseif($comment->commentable->type === \App\Enums\MamaFiled::DoulaSubscription)
                                <a href="{{ route('front.doula-mamas.show', $comment->commentable) }}"
                                   target="_blank" rel="noopener" class="text-decoration-none">
                                    {{ $mamaTypeName }}
                                </a>
                            @elseif($comment->commentable->type === \App\Enums\MamaFiled::MonthlySubscription)
                                <a href="{{ route('front.monthly-mamas.show', $comment->commentable) }}"
                                   target="_blank" rel="noopener" class="text-decoration-none">
                                    {{ $mamaTypeName }}
                                </a>
                            @else
                                <span>{{ $mamaTypeName }}</span>
                            @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>

                    <td class="text-center">
                        @if($comment->rate > 0)
                            <span class="text-warning fw-bold">
                                <i class="bi bi-star-fill"></i> {{ $comment->rate }}
                            </span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>

                    <td class="fw-medium" title="{{ $comment->body }}">
                        {{ \Illuminate\Support\Str::limit($comment->body, 40) }}
                        @if(filled($comment->admin_response))
                            <div class="small text-success mt-1" title="{{ $comment->admin_response }}">
                                <i class="bi bi-reply-fill"></i>
                                {{ \Illuminate\Support\Str::limit($comment->admin_response, 30) }}
                            </div>
                        @endif
                    </td>

                    <td class="text-center">
                        @if($comment->status === \App\Enums\Status::Active)
                            <span class="badge badge-status-active">تایید شده</span>
                        @elseif($comment->status === \App\Enums\Status::Inactive)
                            <span class="badge badge-status-inactive">رد شده</span>
                        @else
                            <span class="badge bg-secondary">در انتظار تایید</span>
                        @endif
                    </td>

                    <td class="text-center text-muted">
                        {{ \Morilog\Jalali\Jalalian::fromDateTime($comment->created_at)->format('Y/m/d') }}
                    </td>

                    <td class="text-center">
                        <div class="d-flex justify-content-center gap-1">
                            @if($comment->status !== \App\Enums\Status::Active)
                                <button type="button"
                                        wire:click="approve({{ $comment->id }})"
                                        wire:confirm="این نظر تایید و در سایت منتشر شود؟"
                                        class="btn btn-sm btn-success">
                                    <i class="bi bi-check-lg"></i> تایید
                                </button>
                            @endif

                            @if($comment->status !== \App\Enums\Status::Inactive)
                                <button type="button"
                                        wire:click="reject({{ $comment->id }})"
                                        wire:confirm="این نظر رد شود؟"
                                        class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-x-lg"></i> رد
                                </button>
                            @endif

                            <button type="button"
                                    wire:click="editResponse({{ $comment->id }})"
                                    class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-reply"></i> پاسخ
                            </button>
                        </div>
                    </td>
                </tr>

                @if($responseId === $comment->id)
                    <tr class="admin-response-row">
                        <td colspan="7">
                            <div class="admin-response-editor">
                                <label class="form-label small text-muted mb-1">
                                    پاسخ ادمین (در سایت زیر همین نظر نمایش داده می‌شود)
                                </label>

                                <textarea wire:model.defer="responseText"
                                          rows="3"
                                          maxlength="255"
                                          class="form-control custom-input @error('responseText') is-invalid @enderror"
                                          placeholder="پاسخ شما به این نظر..."></textarea>
                                @error('responseText') <div class="invalid-feedback">{{ $message }}</div> @enderror

                                <div class="d-flex gap-2 mt-2">
                                    <button type="button" wire:click="saveResponse" class="btn btn-sm btn-theme-primary">
                                        <i class="bi bi-check-lg"></i> ذخیره پاسخ
                                    </button>
                                    <button type="button" wire:click="cancelResponse"
                                            class="btn btn-sm btn-outline-secondary">
                                        انصراف
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted">
                        نظری با این مشخصات یافت نشد.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $comments->links('pagination::bootstrap-5') }}
    </div>
</div>
