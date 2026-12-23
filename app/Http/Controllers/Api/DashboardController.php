<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Http\Resources\LiveClassResource;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): JsonResponse
    {
        $data = $dashboard->for($request->user());

        return response()->json([
            'counts' => $data['counts'],
            'upcoming_classes' => LiveClassResource::collection($data['upcoming']),
            'courses' => CourseResource::collection($data['courses']),
        ]);
    }
}
