<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ConversionController extends Controller
{
    /**
     * Mocking an external web service for unit conversion and BMI verification.
     */
    public function convert(Request $request)
    {
        $type = $request->query('type'); // 'kilo_to_lbs' or 'lbs_to_kilo'
        $value = (float)$request->query('value');

        if (!$type || !$value) {
            return response()->json(['error' => 'Missing type or value'], 400);
        }

        // In a real scenario, we would do:
        // $response = Http::get("https://api.external-service.com/convert?from=...&to=...");
        // return $response->json();

        if ($type === 'kilo_to_lbs') {
            $result = $value * 2.20462;
            return response()->json(['original' => $value, 'converted' => $result, 'unit' => 'lbs']);
        } elseif ($type === 'lbs_to_kilo') {
            $result = $value / 2.20462;
            return response()->json(['original' => $value, 'converted' => $result, 'unit' => 'kg']);
        }

        return response()->json(['error' => 'Invalid type'], 400);
    }

    public function verifyBmi(Request $request)
    {
        $weight = (float)$request->query('weight'); // kg
        $height = (float)$request->query('height'); // meters

        if (!$weight || !$height) {
            return response()->json(['error' => 'Missing weight or height'], 400);
        }

        // Mocking external BMI calculation service
        $bmi = $weight / ($height * $height);

        return response()->json([
            'weight' => $weight,
            'height' => $height,
            'calculated_bmi' => round($bmi, 2),
            'verified' => true
        ]);
    }
}
