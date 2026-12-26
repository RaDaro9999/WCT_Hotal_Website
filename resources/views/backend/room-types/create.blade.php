@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">Add Room Type</h4>
        <a href="{{ route('room-types.index') }}" class="btn btn-outline-secondary">Back</a>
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
            <form action="{{ route('room-types.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="title" value="{{ old('title') }}" class="form-control" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="price" class="form-label">Price ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="price" id="price" value="{{ old('price') }}" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="star" class="form-label">Star Rating (1–5)</label>
                        <input type="number" min="1" max="5" name="star" id="star" value="{{ old('star') }}" class="form-control">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="thumbnail" class="form-label">Thumbnail Image</label>
                    <input type="file" name="thumbnail" id="thumbnail" class="form-control" accept="image/*">
                </div>

                <div class="mb-3">
                    <label for="accessories" class="form-label">Accessories <small class="text-muted">(comma-separated, e.g. WiFi, AC, TV, Balcony)</small></label>
                    <input type="text" name="accessories" id="accessories" value="{{ old('accessories') }}" class="form-control">
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea name="description" id="description" rows="4" class="form-control">{{ old('description') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">Save Room Type</button>
            </form>
        </div>
    </div>
</div>
@endsection
