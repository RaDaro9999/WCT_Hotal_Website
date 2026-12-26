@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">Room Types</h4>
        <a href="{{ route('room-types.create') }}" class="btn btn-primary">+ Add Room Type</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Thumbnail</th>
                        <th>Title</th>
                        <th>Price</th>
                        <th>Star</th>
                        <th>Rooms</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roomTypes as $roomType)
                        <tr>
                            <td>{{ $roomType->id }}</td>
                            <td>
                                @if ($roomType->thumbnail)
                                    <img src="{{ asset('storage/' . $roomType->thumbnail) }}" alt="{{ $roomType->title }}" width="70" height="50" class="rounded object-fit-cover">
                                @else
                                    <span class="text-muted small">No image</span>
                                @endif
                            </td>
                            <td class="fw-semibold">{{ $roomType->title }}</td>
                            <td>${{ number_format($roomType->price, 2) }}</td>
                            <td>{{ $roomType->star ? $roomType->star . ' ★' : '-' }}</td>
                            <td>{{ $roomType->rooms_count }}</td>
                            <td class="text-end">
                                <a href="{{ route('room-types.show', $roomType) }}" class="btn btn-sm btn-outline-info">View</a>
                                <a href="{{ route('room-types.edit', $roomType) }}" class="btn btn-sm btn-outline-warning">Edit</a>
                                <form action="{{ route('room-types.destroy', $roomType) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this room type?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No room types found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $roomTypes->links() }}
    </div>
</div>
@endsection
