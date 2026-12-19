@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <a href="{{ url()->previous() === url()->current() ? route('notes.index') : url()->previous() }}" class="btn btn-outline-secondary btn-sm">
                    &larr; Quay lại
                </a>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-secondary">Chỉ xem</span>
                    @if($canEdit)
                        <a href="{{ route('notes.edit', $note->id) }}" class="btn btn-primary btn-sm">Chỉnh sửa</a>
                    @endif
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="fw-bold mb-2">{{ $note->title }}</h2>
                    <p class="text-muted small mb-3">
                        Tác giả: <strong>{{ $note->user->name }}</strong>
                        &middot; Cập nhật lần cuối: {{ $note->updated_at->format('d/m/Y H:i') }}
                    </p>

                    @if($note->labels->count() > 0)
                        <div class="mb-3 d-flex flex-wrap gap-1">
                            @foreach($note->labels as $label)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $label->name }}</span>
                            @endforeach
                        </div>
                    @endif

                    <hr>

                    <div class="note-content lh-lg">
                        {!! $safeContent !!}
                    </div>

                    @if($note->images->count() > 0 || $note->image_path)
                        <hr>
                        <h6 class="fw-bold text-muted mb-3">Hình ảnh đính kèm</h6>
                        <div class="row g-3">
                            @if($note->image_path)
                                <div class="col-6 col-md-4">
                                    <img src="{{ asset($note->image_path) }}" alt="Ảnh ghi chú" class="img-fluid rounded border">
                                </div>
                            @endif
                            @foreach($note->images as $img)
                                <div class="col-6 col-md-4">
                                    <img src="{{ asset($img->image_path) }}" alt="Ảnh đính kèm" class="img-fluid rounded border">
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
