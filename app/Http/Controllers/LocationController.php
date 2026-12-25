<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Location;

class LocationController extends Controller
{
    /**
     * Store a new geo-fencing location for attendance
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'latitude' => 'required|string',
            'longitude' => 'required|string',
            'radius' => 'nullable|numeric|min:10|max:5000',
        ]);

        $lat = str_replace(',', '.', trim((string) $request->latitude));
        $lng = str_replace(',', '.', trim((string) $request->longitude));
        if (!is_numeric($lat) || !is_numeric($lng) || (float) $lat < -90 || (float) $lat > 90 || (float) $lng < -180 || (float) $lng > 180) {
            return response()->json([
                'success' => false,
                'message' => 'Format koordinat Latitude/Longitude tidak valid.',
            ], 422);
        }

        $location = Location::create([
            'name' => $request->name,
            'latitude' => (float) $lat,
            'longitude' => (float) $lng,
            'radius' => $request->radius ?: 100
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Titik lokasi berhasil didaftarkan.',
            'data' => $location
        ]);
    }
}
