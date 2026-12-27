<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Activity;

class ActivityController extends Controller
{
    public function index()
    {
        return response()->json(Activity::all());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'met_value' => 'required|numeric|min:0',
        ]);

        $activity = Activity::create($validated);

        return response()->json($activity, 201);
    }
}
