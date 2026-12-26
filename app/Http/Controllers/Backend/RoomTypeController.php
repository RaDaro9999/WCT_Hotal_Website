<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RoomTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $roomTypes = RoomType::withCount('rooms')->latest()->paginate(10);

        return view('backend.room-types.index', compact('roomTypes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('backend.room-types.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'price'       => ['required', 'numeric', 'min:0'],
            'star'        => ['nullable', 'integer', 'min:1', 'max:5'],
            'thumbnail'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'accessories' => ['nullable', 'string'], // Comma-separated input, converted to array
            'description' => ['nullable', 'string'],
        ]);

        // Handle thumbnail upload if provided
        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $request->file('thumbnail')->store('room-types', 'public');
        }

        // Convert comma-separated accessories string into a clean array for json:unicode cast
        $validated['accessories'] = $this->parseAccessories($request->input('accessories'));

        RoomType::create($validated);

        return redirect()
            ->route('room-types.index')
            ->with('success', 'Room type created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(RoomType $roomType)
    {
        $roomType->load('rooms');

        return view('backend.room-types.show', compact('roomType'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(RoomType $roomType)
    {
        return view('backend.room-types.edit', compact('roomType'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, RoomType $roomType)
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'price'       => ['required', 'numeric', 'min:0'],
            'star'        => ['nullable', 'integer', 'min:1', 'max:5'],
            'thumbnail'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'accessories' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
        ]);

        // Replace old thumbnail if a new one is uploaded
        if ($request->hasFile('thumbnail')) {
            if ($roomType->thumbnail && Storage::disk('public')->exists($roomType->thumbnail)) {
                Storage::disk('public')->delete($roomType->thumbnail);
            }
            $validated['thumbnail'] = $request->file('thumbnail')->store('room-types', 'public');
        }

        $validated['accessories'] = $this->parseAccessories($request->input('accessories'));

        $roomType->update($validated);

        return redirect()
            ->route('room-types.index')
            ->with('success', 'Room type updated successfully.');
    }

    /**
     * Remove the specified resource from storage (Soft Delete).
     */
    public function destroy(RoomType $roomType)
    {
        $roomType->delete();

        return redirect()
            ->route('room-types.index')
            ->with('success', 'Room type deleted successfully.');
    }

    /**
     * Helper to convert a comma-separated string into a clean array.
     */
    private function parseAccessories(?string $raw): array
    {
        if (empty($raw)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }
}
