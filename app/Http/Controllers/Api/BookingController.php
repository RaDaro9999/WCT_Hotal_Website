<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Customer: Create Booking
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'adults' => ['required', 'integer', 'min:1'],
            'children' => ['nullable', 'integer', 'min:0'],
            'number_of_rooms' => ['required', 'integer', 'min:1'],
            'special_request' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking = DB::transaction(function () use ($data, $request) {
            // Lock the room row so simultaneous booking requests
            // cannot reserve the same remaining inventory.
            $room = Room::whereKey($data['room_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $totalRooms = (int) $room->total_rooms;
            $requestedRooms = (int) $data['number_of_rooms'];

            if ($totalRooms < 1 || $requestedRooms > $totalRooms) {
                throw ValidationException::withMessages([
                    'number_of_rooms' => 'The requested number of rooms is unavailable.',
                ]);
            }

            $checkIn = Carbon::parse($data['check_in'])->startOfDay();
            $checkOut = Carbon::parse($data['check_out'])->startOfDay();

            // Only pending and approved bookings reserve inventory.
            $existingBookings = Booking::where('room_id', $room->id)
                ->whereIn('status', ['pending', 'approved'])
                ->whereDate('check_in', '<', $checkOut->toDateString())
                ->whereDate('check_out', '>', $checkIn->toDateString())
                ->get(['check_in', 'check_out', 'number_of_rooms']);

            // Check each night separately to find peak occupancy.
            for (
                $night = $checkIn->copy();
                $night->lt($checkOut);
                $night->addDay()
            ) {
                $occupied = 0;

                foreach ($existingBookings as $existing) {
                    $existingIn = Carbon::parse($existing->check_in)->startOfDay();
                    $existingOut = Carbon::parse($existing->check_out)->startOfDay();

                    if ($existingIn->lte($night) && $existingOut->gt($night)) {
                        $occupied += (int) $existing->number_of_rooms;
                    }
                }

                if (($occupied + $requestedRooms) > $totalRooms) {
                    throw ValidationException::withMessages([
                        'room_id' => 'Sorry, this room is not available for the selected dates.',
                    ]);
                }
            }

            $nights = $checkIn->diffInDays($checkOut);
            $price = (float) $room->price_per_night;
            $total = $price * $nights * $requestedRooms;

            return Booking::create([
                'booking_code' => 'BK-' . strtoupper(Str::random(10)),
                'user_id' => $request->user()->id,
                'room_id' => $room->id,

                'contact_name' => $data['contact_name'],
                'contact_email' => $data['contact_email'],
                'contact_phone' => $data['contact_phone'],

                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),

                'adults' => $data['adults'],
                'children' => $data['children'] ?? 0,
                'number_of_rooms' => $requestedRooms,

                'price_per_night' => $price,
                'total_amount' => $total,

                'special_request' => $data['special_request'] ?? null,
                'status' => 'pending',
            ]);
        });

        $this->notifyBookingParties(
            $booking,
            'New booking request',
            'A new booking request has been submitted and is waiting for approval.'
        );

        return response()->json([
            'message' => 'Booking request created successfully.',
            'booking' => $booking->load('room'),
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Customer: My Bookings
    |--------------------------------------------------------------------------
    */

    public function myBookings(Request $request)
    {
        $bookings = Booking::with('room')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return response()->json($bookings);
    }

    /*
    |--------------------------------------------------------------------------
    | Customer: View One Booking
    |--------------------------------------------------------------------------
    */

    public function show(Request $request, Booking $booking)
    {
        $this->authorizeCustomerOrManager($request, $booking);

        return response()->json([
            'booking' => $booking->load(['user', 'room']),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Owner: View Bookings For Their Rooms
    |--------------------------------------------------------------------------
    */

    public function ownerBookings(Request $request)
    {
        $this->requireRole($request, ['owner']);

        $bookings = Booking::with(['user', 'room'])
            ->whereHas('room', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->latest()
            ->paginate(10);

        return response()->json($bookings);
    }

    /*
    |--------------------------------------------------------------------------
    | Owner: Approve Booking
    |--------------------------------------------------------------------------
    */

    public function approve(Request $request, Booking $booking)
    {
        $this->requireRole($request, ['owner', 'admin']);
        $this->ensureRoomOwnerOrAdmin($request, $booking);

        $updated = DB::transaction(function () use ($booking) {
            $room = Room::whereKey($booking->room_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedBooking = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only pending bookings can be approved.',
                ]);
            }

            // Recheck availability at approval time.
            $checkIn = Carbon::parse($lockedBooking->check_in)->startOfDay();
            $checkOut = Carbon::parse($lockedBooking->check_out)->startOfDay();

            $otherBookings = Booking::where('room_id', $room->id)
                ->where('id', '!=', $lockedBooking->id)
                ->whereIn('status', ['pending', 'approved'])
                ->whereDate('check_in', '<', $checkOut->toDateString())
                ->whereDate('check_out', '>', $checkIn->toDateString())
                ->get();

            for (
                $night = $checkIn->copy();
                $night->lt($checkOut);
                $night->addDay()
            ) {
                $occupied = 0;

                foreach ($otherBookings as $other) {
                    $otherIn = Carbon::parse($other->check_in)->startOfDay();
                    $otherOut = Carbon::parse($other->check_out)->startOfDay();

                    if ($otherIn->lte($night) && $otherOut->gt($night)) {
                        $occupied += (int) $other->number_of_rooms;
                    }
                }

                if (
                    $occupied + (int) $lockedBooking->number_of_rooms
                    > (int) $room->total_rooms
                ) {
                    throw ValidationException::withMessages([
                        'booking' => 'There is no longer enough room availability for this booking.',
                    ]);
                }
            }

            $lockedBooking->update(['status' => 'approved']);

            return $lockedBooking;
        });

        $this->notifyBookingParties(
            $updated,
            'Booking approved',
            'Your booking has been approved.'
        );

        return response()->json([
            'message' => 'Booking approved successfully.',
            'booking' => $updated->fresh()->load('room'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Owner: Decline Booking
    |--------------------------------------------------------------------------
    */

    public function decline(Request $request, Booking $booking)
    {
        $this->requireRole($request, ['owner', 'admin']);
        $this->ensureRoomOwnerOrAdmin($request, $booking);

        if ($booking->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Only pending bookings can be declined.',
            ]);
        }

        $booking->update(['status' => 'declined']);

        $this->notifyBookingParties(
            $booking,
            'Booking declined',
            'Unfortunately, your booking request has been declined.'
        );

        return response()->json([
            'message' => 'Booking declined successfully.',
            'booking' => $booking->fresh(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Customer: Cancel Booking
    |--------------------------------------------------------------------------
    */

    public function cancel(Request $request, Booking $booking)
    {
        if (
            $booking->user_id !== $request->user()->id
            && $request->user()->role !== 'admin'
        ) {
            return response()->json([
                'message' => 'You are not allowed to cancel this booking.',
            ], 403);
        }

        if (!in_array($booking->status, ['pending', 'approved'])) {
            throw ValidationException::withMessages([
                'status' => 'This booking cannot be cancelled.',
            ]);
        }

        $booking->update(['status' => 'cancelled']);

        $this->notifyBookingParties(
            $booking,
            'Booking cancelled',
            'A booking has been cancelled.'
        );

        return response()->json([
            'message' => 'Booking cancelled successfully.',
            'booking' => $booking->fresh(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Admin: View All Bookings
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $this->requireRole($request, ['admin']);

        $bookings = Booking::with(['user', 'room'])
            ->latest()
            ->paginate(15);

        return response()->json($bookings);
    }

    /*
    |--------------------------------------------------------------------------
    | Admin: Booking Summary
    |--------------------------------------------------------------------------
    */

    public function summary(Request $request)
    {
        $this->requireRole($request, ['admin']);

        return response()->json([
            'total' => Booking::count(),
            'pending' => Booking::where('status', 'pending')->count(),
            'approved' => Booking::where('status', 'approved')->count(),
            'declined' => Booking::where('status', 'declined')->count(),
            'cancelled' => Booking::where('status', 'cancelled')->count(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Helpers
    |--------------------------------------------------------------------------
    */

    private function requireRole(Request $request, array $roles): void
    {
        if (!in_array($request->user()->role, $roles)) {
            abort(403, 'You are not authorized to perform this action.');
        }
    }

    private function ensureRoomOwnerOrAdmin(
        Request $request,
        Booking $booking
    ): void {
        $room = Room::findOrFail($booking->room_id);

        if (
            $request->user()->role !== 'admin'
            && (int) $room->user_id !== (int) $request->user()->id
        ) {
            abort(403, 'You cannot manage bookings for this room.');
        }
    }

    private function authorizeCustomerOrManager(
        Request $request,
        Booking $booking
    ): void {
        $user = $request->user();

        if ($user->role === 'admin') {
            return;
        }

        if ($user->id === $booking->user_id) {
            return;
        }

        if (
            $user->role === 'owner'
            && (int) Room::findOrFail($booking->room_id)->user_id === (int) $user->id
        ) {
            return;
        }

        abort(403, 'You cannot view this booking.');
    }

    /*
    |--------------------------------------------------------------------------
    | Email Notifications
    |--------------------------------------------------------------------------
    */

    private function notifyBookingParties(
        Booking $booking,
        string $subject,
        string $message
    ): void {
        $booking->loadMissing(['user', 'room']);

        $emails = [
            $booking->contact_email,
        ];

        // Assumption: rooms.user_id identifies its property owner.
        if ($booking->room && $booking->room->user_id) {
            $owner = User::find($booking->room->user_id);

            if ($owner) {
                $emails[] = $owner->email;
            }
        }

        $emails = array_unique(array_filter($emails));

        foreach ($emails as $email) {
            try {
                Mail::raw(
                    $message .
                    "\nBooking code: " . $booking->booking_code .
                    "\nStatus: " . $booking->status,
                    function ($mail) use ($email, $subject) {
                        $mail->to($email)->subject($subject);
                    }
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
