@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">{{ $room->title }}</h4>
        <div>
            <a href="{{ route('rooms.edit', $room) }}" class="btn btn-warning">Edit</a>
            <a href="{{ route('rooms.index') }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <p><strong>Room Type:</strong> {{ $room->roomType?->title ?? '-' }}</p>
            <p><strong>Price:</strong> {{ $room->roomType ? '$' . number_format($room->roomType->price, 2) : '-' }}</p>
            <p><strong>Floor:</strong> {{ $room->floor ?? '-' }}</p>
        </div>
    </div>
</div>
@endsection
