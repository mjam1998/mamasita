@extends('panel.layout.master')

@php
    $titles = [
        'online-visits' => ['ویزیت آنلاین من', 'bi-camera-video'],
        'doula' => ['اشتراک ماما همراه من', 'bi-heart-pulse'],
        'monthly' => ['اشتراک ماهانه من', 'bi-calendar2-check'],
    ];
    [$title, $icon] = $titles[$type];
@endphp

@section('content')
<div class="panel-page py-3">
    <div class="panel-page__header">
        <h4 class="panel-page__title"><i class="bi {{ $icon }} ms-2"></i>{{ $title }}</h4>
    </div>
    @livewire('user.subscription-table', ['type' => $type])
</div>
@endsection
