<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ActivityLog;

class StatsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $logs = $user->activityLogs()->orderBy('recorded_at', 'asc')->get();

        if ($logs->isEmpty()) {
            return response()->json([
                'average_calories' => 0,
                'max_calories' => 0,
                'biggest_weight_loss_interval_kg' => 0,
            ]);
        }

        $totalCalories = $logs->sum('calories_burned');
        $avgCalories = $totalCalories / $logs->count();
        $maxCalories = $logs->max('calories_burned');

        // Biggest weight loss interval between activities (cumulative)
        $sortedLogs = $logs->sortBy('recorded_at')->values();
        $maxIntervalLoss = 0;

        for ($i = 1; $i < $sortedLogs->count(); $i++) {
            // The difference in cumulative weight lost between two sessions
            $diff = $sortedLogs[$i]->weight_lost_kg - $sortedLogs[$i-1]->weight_lost_kg;
            if ($diff > $maxIntervalLoss) {
                $maxIntervalLoss = $diff;
            }
        }

        return response()->json([
            'average_calories' => round($avgCalories, 2),
            'max_calories' => round($maxCalories, 2),
            'biggest_weight_loss_interval_kg' => round($maxIntervalLoss, 4),
        ]);
    }
}
