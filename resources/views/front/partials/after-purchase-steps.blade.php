@php($steps = $steps ?? [])

@if(count($steps))
    <div class="course-panel">
        <h2 class="course-panel-title">
            <i class="bi bi-signpost-split"></i> بعد از خرید چه اتفاقی می‌افتد؟
        </h2>

        <div class="after-purchase">
            @foreach($steps as $index => $step)
                <div class="after-purchase-card">
                    <span class="after-purchase-step">{{ $index + 1 }}</span>
                    <div>
                        <h4>{{ $step['title'] }}</h4>
                        @if(!empty($step['text']))
                            <p>{{ $step['text'] }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
