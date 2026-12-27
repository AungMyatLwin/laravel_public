<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function profile(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'name' => $user->name,
            'email' => $user->email,
            'height' => $user->height,
            'weight_kg' => $user->weight_kg,
            'unit_preference' => $user->unit_preference,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'height' => 'nullable|numeric|min:0.5|max:3', // meters
            'weight_kg' => 'nullable|numeric|min:1|max:500', // kg
            'unit_preference' => 'nullable|in:kg,lbs',
        ]);

        $user = $request->user();
        
        if ($request->has('height')) {
            $user->height = $request->height;
        }
        
        if ($request->has('weight_kg')) {
            $user->weight_kg = $request->weight_kg;
        }

        if ($request->has('unit_preference')) {
            $user->unit_preference = $request->unit_preference;
        }

        $user->save();

        return response()->json([
            'message' => 'Profile updated successfully',
            'profile' => [
                'height' => $user->height,
                'weight_kg' => $user->weight_kg,
                'unit_preference' => $user->unit_preference,
            ]
        ]);
    }
}
