<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Inventory::with('service');

            if ($request->has('tenant_id')) {
                $query->where('tenant_id', $request->tenant_id);
            }

            if ($request->has('service_id')) {
                $query->where('service_id', $request->service_id);
            }

            if ($request->has('low_stock')) {
                $query->whereColumn('available_quantity', '<=', 'minimum_stock');
            }

            $inventories = $query->orderBy('created_at', 'desc')
                ->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'data' => $inventories->items(),
                'pagination' => [
                    'current_page' => $inventories->currentPage(),
                    'last_page' => $inventories->lastPage(),
                    'per_page' => $inventories->perPage(),
                    'total' => $inventories->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to list inventory', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve inventory',
            ], 500);
        }
    }

    public function show(string $id): JsonResponse
    {
        try {
            $inventory = Inventory::with('service', 'reservations')->findOrFail($id);
            return response()->json([
                'success' => true,
                'data' => $inventory,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory not found',
            ], 404);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'tenant_id' => 'required|integer|exists:tenants,id',
                'service_id' => 'required|integer|exists:services,id',
                'available_quantity' => 'required|integer|min:0',
                'minimum_stock' => 'required|integer|min:0',
                'available_from' => 'nullable|date',
                'available_to' => 'nullable|date|after:available_from',
                'unit' => 'nullable|string|max:50',
                'price_per_unit' => 'nullable|numeric|min:0',
            ]);

            $inventory = Inventory::create($validated);

            Log::info('Inventory created', ['inventory_id' => $inventory->id]);

            return response()->json([
                'success' => true,
                'message' => 'Inventory created',
                'data' => $inventory,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Inventory creation failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create inventory',
            ], 500);
        }
    }

    public function update(Request $request, string $id): JsonResponse
    {
        try {
            $inventory = Inventory::findOrFail($id);
            $validated = $request->validate([
                'available_quantity' => 'sometimes|integer|min:0',
                'minimum_stock' => 'sometimes|integer|min:0',
                'available_from' => 'sometimes|date',
                'available_to' => 'sometimes|date',
                'unit' => 'sometimes|string|max:50',
                'price_per_unit' => 'sometimes|numeric|min:0',
            ]);
            $inventory->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Inventory updated',
                'data' => $inventory,
            ]);
        } catch (\Exception $e) {
            Log::error('Inventory update failed', [
                'error' => $e->getMessage(),
                'inventory_id' => $id,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update inventory',
            ], 500);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        try {
            $inventory = Inventory::findOrFail($id);
            $inventory->delete();
            return response()->json([
                'success' => true,
                'message' => 'Inventory deleted',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete inventory',
            ], 500);
        }
    }
}
