<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\JsonResponse;

class ProjectStatsController extends Controller
{
    /**
     * Bar chart: tasks per active project.
     */
    public function index(): JsonResponse
    {
        $projects = Project::where('status', 'active')
            ->orderByDesc('tasks_count')
            ->get(['name', 'tasks_count']);

        return response()->json(['projects' => $projects]);
    }
}
