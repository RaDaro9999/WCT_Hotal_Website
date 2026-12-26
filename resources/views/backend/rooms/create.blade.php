@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">Add Room</h4>
        <a href="{{ route('rooms.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form action="{{ route('rooms.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="room_type_id" class="form-label">Room Type <span class="text-danger">*</span></label>
                    <select name="room_type_id" id="room_type_id" class="form-select" required>
                        <option value="">-- Select Room Type --</option>
                        @foreach ($roomTypes as $roomType)
                            <option value="{{ $roomType->id }}" {{ old('room_type_id') == $roomType->id ? 'selected' : '' }}>
                                {{ $roomType->title }} (${{ number_format($roomType->price, 2) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="title" class="form-label">Room Title / Number <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="title" value="{{ old('title') }}" class="form-control" placeholder="e.g. Room 101" required>
                </div>

                <div class="mb-3">
                    <label for="floor" class="form-label">Floor</label>
                    <input type="text" name="floor" id="floor" value="{{ old('floor') }}" class="form-control" placeholder="e.g. 1">
                </div>

                <button type="submit" class="btn btn-primary">Save Room</button>
            </form>
        </div>
    </div>
</div>
@endsection
