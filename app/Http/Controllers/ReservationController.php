<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Inventory;
use App\Services\SQSService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    protected SQSService $sqs;

    public function __construct(SQSService $sqs)
    {
        $this->sqs = $sqs;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $query = Reservation::with('inventory', 'booking');

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('inventory_id')) {
                $query->where('inventory_id', $request->inventory_id);
            }

            $reservations = $query->orderBy('created_at', 'desc')
                ->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'data' => $reservations->items(),
                'pagination' => [
                    'current_page' => $reservations->currentPage(),
                    'last_page' => $reservations->lastPage(),
                    'per_page' => $reservations->perPage(),
                    'total' => $reservations->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to list reservations', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve reservations',
            ], 500);
        }
    }

    public function show(string $id): JsonResponse
    {
        try {
            $reservation = Reservation::with('inventory', 'booking')->findOrFail($id);
            return response()->json([
                'success' => true,
                'data' => $reservation,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Reservation not found',
            ], 404);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'inventory_id' => 'required|integer|exists:inventories,id',
                'booking_id' => 'required|integer|exists:bookings,id',
                'quantity' => 'required|integer|min:1',
                'status' => 'nullable|in:reserved,consumed,cancelled',
            ]);

            $inventory = Inventory::findOrFail($validated['inventory_id']);

            if ($inventory->available_quantity < $validated['quantity']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient inventory quantity',
                ], 400);
            }

            $reservation = Reservation::create([
                'inventory_id' => $validated['inventory_id'],
                'booking_id' => $validated['booking_id'],
                'quantity' => $validated['quantity'],
                'status' => $validated['status'] ?? 'reserved',
                'reserved_at' => now(),
            ]);

            // Decrement inventory
            $inventory->decrement('available_quantity', $validated['quantity']);

            Log::info('Reservation created', [
                'reservation_id' => $reservation->id,
                'inventory_id' => $inventory->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Reservation created',
                'data' => $reservation,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Reservation creation failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create reservation',
            ], 500);
        }
    }

    public function update(Request $request, string $id): JsonResponse
    {
        try {
            $reservation = Reservation::findOrFail($id);
            $validated = $request->validate([
                'status' => 'sometimes|in:reserved,consumed,cancelled',
                'quantity' => 'sometimes|integer|min:1',
            ]);
            $reservation->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Reservation updated',
                'data' => $reservation,
            ]);
        } catch (\Exception $e) {
            Log::error('Reservation update failed', [
                'error' => $e->getMessage(),
                'reservation_id' => $id,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update reservation',
            ], 500);
        }
    }
}
