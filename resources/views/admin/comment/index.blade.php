@extends('admin.layout.master')

@section('content')

    <div class="d-flex align-items-center justify-content-between mb-4">
        <h3 class="section-title mb-0">
            <i class="bi bi-chat-dots"></i> مدیریت نظرات
        </h3>
    </div>

    @if(session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <span>{{ session('success') }}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @livewire('admin.admin-comment-table')

@endsection
