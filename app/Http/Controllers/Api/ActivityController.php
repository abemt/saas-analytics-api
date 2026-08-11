<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    /**
     * Paginated, sortable, searchable activity feed for the dashboard table.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sort' => 'sometimes|in:occurred_at,actor_name,type',
            'dir' => 'sometimes|in:asc,desc',
            'search' => 'sometimes|string|max:100',
            'per_page' => 'sometimes|integer|min:5|max:50',
        ]);

        $events = Event::query()
            ->with('project:id,name')
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('actor_name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy($validated['sort'] ?? 'occurred_at', $validated['dir'] ?? 'desc')
            ->paginate($validated['per_page'] ?? 10);

        return response()->json($events);
    }
}
