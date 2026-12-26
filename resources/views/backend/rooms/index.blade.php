@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">Rooms</h4>
        <a href="{{ route('rooms.create') }}" class="btn btn-primary">+ Add Room</a>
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
                        <th>Title</th>
                        <th>Room Type</th>
                        <th>Floor</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rooms as $room)
                        <tr>
                            <td>{{ $room->id }}</td>
                            <td class="fw-semibold">{{ $room->title }}</td>
                            <td>{{ $room->roomType?->title ?? '-' }}</td>
                            <td>{{ $room->floor ?? '-' }}</td>
                            <td class="text-end">
                                <a href="{{ route('rooms.show', $room) }}" class="btn btn-sm btn-outline-info">View</a>
                                <a href="{{ route('rooms.edit', $room) }}" class="btn btn-sm btn-outline-warning">Edit</a>
                                <form action="{{ route('rooms.destroy', $room) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this room?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No rooms found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $rooms->links() }}
    </div>
</div>
@endsection
