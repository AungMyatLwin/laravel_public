<?php

namespace App\Services;

use App\Models\User;
use App\Models\Activity;
use App\Models\ActivityLog;

class FitnessService
{
    /**
     * Calculate BMI based on height and weight.
     */
    public function calculateBmi(float $height, float $weightKg): float
    {
        if ($height <= 0) {
            throw new \InvalidArgumentException("Height must be greater than zero.");
        }

        return $weightKg / ($height * $height);
    }

    /**
     * Calculate calories burned based on MET, weight (kg), and duration.
     */
    public function calculateCaloriesBurned(float $met, float $weightKg, int $durationMinutes): float
    {
        // Formula: Calories = MET * Weight_kg * (Duration / 60)
        return $met * $weightKg * ($durationMinutes / 60);
    }

    /**
     * Estimate weight lost based on calories burned.
     * 7,700 calories per kg.
     */
    public function estimateWeightLost(float $caloriesBurned): array
    {
        $weightLostKg = $caloriesBurned / 7700;
        $weightLostLbs = $weightLostKg * 2.20462;

        return [
            'kg' => $weightLostKg,
            'lbs' => $weightLostLbs,
        ];
    }

    /**
     * Convert KG to LBS.
     */
    public function kgToLbs(float $kg): float
    {
        return $kg * 2.20462;
    }

    /**
     * Convert LBS to KG.
     */
    public function lbsToKg(float $lbs): float
    {
        return $lbs / 2.20462;
    }
}
