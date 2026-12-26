@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">{{ $roomType->title }}</h4>
        <div>
            <a href="{{ route('room-types.edit', $roomType) }}" class="btn btn-warning">Edit</a>
            <a href="{{ route('room-types.index') }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="row g-4">
                @if ($roomType->thumbnail)
                    <div class="col-md-4">
                        <img src="{{ asset('storage/' . $roomType->thumbnail) }}" alt="{{ $roomType->title }}" class="img-fluid rounded">
                    </div>
                @endif
                <div class="col-md-8">
                    <p><strong>Price:</strong> ${{ number_format($roomType->price, 2) }}</p>
                    <p><strong>Star Rating:</strong> {{ $roomType->star ? $roomType->star . ' ★' : '-' }}</p>
                    <p>
                        <strong>Accessories:</strong>
                        @if (!empty($roomType->accessories))
                            @foreach ($roomType->accessories as $item)
                                <span class="badge bg-secondary me-1">{{ $item }}</span>
                            @endforeach
                        @else
                            <span class="text-muted">None</span>
                        @endif
                    </p>
                    <p><strong>Description:</strong> {{ $roomType->description ?: 'No description provided.' }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header fw-bold">Rooms in this type ({{ $roomType->rooms->count() }})</div>
        <div class="card-body">
            @forelse ($roomType->rooms as $room)
                <span class="badge bg-light text-dark border me-1 mb-1">
                    {{ $room->title }} @if($room->floor) (Floor {{ $room->floor }}) @endif
                </span>
            @empty
                <span class="text-muted">No rooms assigned yet.</span>
            @endforelse
        </div>
    </div>
</div>
@endsection
