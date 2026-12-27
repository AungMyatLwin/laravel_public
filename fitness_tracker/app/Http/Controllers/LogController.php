<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ActivityLog;
use App\Models\Activity;
use App\Services\FitnessService;
use Illuminate\Support\Facades\Auth;

class LogController extends Controller
{
    protected $fitnessService;

    public function __construct(FitnessService $fitnessService)
    {
        $this->fitnessService = $fitnessService;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $extended = $request->query('extended', 'false') === 'true';

        $logs = $user->activityLogs()
            ->with('activity')
            ->orderBy('recorded_at', 'desc')
            ->get();

        if ($extended) {
            return response()->json([
                'type' => 'extended',
                'logs' => $logs,
                'statistics' => $this->calculateStats($logs)
            ]);
        }

        // Basic log might only include essential info. 
        // For simplicity, I'll just return the logs but maybe filtered if needed.
        return response()->json([
            'type' => 'basic',
            'logs' => $logs
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'activity_id' => 'required|exists:activities,id',
            'duration_minutes' => 'required|integer|min:1|max:1440', // up to 24 hours
        ]);

        $activity = Activity::findOrFail($validated['activity_id']);
        $duration = $validated['duration_minutes'];

        // Get user weight in KG for calculation regardless of preference
        $weightKg = $user->weight_kg;

        if (!$weightKg) {
            return response()->json(['error' => 'Weight not set. Please update profile first.'], 422);
        }

        $caloriesBurned = $this->fitnessService->calculateCaloriesBurned($activity->met_value, $weightKg, $duration);
        $weightLostData = $this->fitnessService->estimateWeightLost($caloriesBurned);

        $log = ActivityLog::create([
            'user_id' => $user->id,
            'activity_id' => $activity->id,
            'duration_minutes' => $duration,
            'calories_burned' => $caloriesBurned,
            'weight_lost_kg' => $weightLostData['kg'],
            'weight_lost_lbs' => $weightLostData['lbs'],
            'recorded_at' => now(),
        ]);

        return response()->json($log, 201);
    }

    private function calculateStats($logs)
    {
        if ($logs->isEmpty()) {
            return [
                'average_calories' => 0,
                'max_calories' => 0,
                'biggest_weight_loss_interval' => 0, // This is tricky without multiple logs. 
                // Let's simplify: biggest weight loss in a single session (already recorded)
            ];
        }

        $totalCalories = $logs->sum('calories_burned');
        $avgCalories = $totalCalories / $logs->count();
        $maxCalories = $logs->max('calories_burned');

        // For biggest weight loss interval, we'd need to compare consecutive logs.
        // Let's implement a simple version: max calories burned in one session is already captured.
        // To satisfy "biggest weight loss interval between activities", we sort by date and diff.
        $sortedLogs = $logs->sortBy('recorded_at')->values();
        $maxIntervalLoss = 0;

        for ($i = 1; $i < $sortedLogs->count(); $i++) {
            // This is a bit complex for a single request, but let's try.
            // We need the weight at that time? The requirement says "biggest weight loss interval between activities".
            // Since we don't track historical weight in the logs (only lost amount), 
            // this might mean total weight lost up to that point or just the difference in cumulative loss.
            $diff = $sortedLogs[$i]->weight_lost_kg - $sortedLogs[$i-1]->weight_lost_kg;
            if ($diff > $maxIntervalLoss) {
                $maxIntervalLoss = $diff;
            }
        }

        return [
            'average_calories' => round($avgCalories, 2),
            'max_calories' => round($maxCalories, 2),
            'biggest_weight_loss_interval_kg' => round($maxIntervalLoss, 4),
        ];
    }
}
