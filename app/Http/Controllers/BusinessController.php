<?php

namespace App\Http\Controllers;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class BusinessController extends Controller
{
    /**
     * Display all businesses
     */
    public function index()
    {
        try {
            $businesses = Business::all();
            return $this->returnJsonResponse(true, 'Success', ['businesses' => $businesses]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    /**
     * Store a new business
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                "name" => "required|min:3",
                "business_type" => "required",
                "phone" => "required",
                "address" => "required",
                "latitude" => "required|numeric",
                "longitude" => "required|numeric",
                "bio" => "required",
            ]);

            if ($validator->fails()) {
                return $this->returnJsonResponse(false, 'Validation failed.', [
                    "errors" => $validator->errors()->toArray()
                ]);
            }

            Business::create(array_merge($request->all(), ['type' => $request->business_type]));
            return $this->returnJsonResponse(true, 'Business created successfully.', []);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            Log::error($exception->getTraceAsString());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    /**
     * Show a single business
     */
    public function show($id)
    {
        try {
            $business = Business::findOrFail($id);
            return $this->returnJsonResponse(true, 'Success', ['business' => $business]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    /**
     * Update a business
     */
    public function update(Request $request, $id)
    {
        try {
            $business = Business::findOrFail($id);
            $business->update(array_merge($request->all(), ['type' => $request->business_type]));
            return $this->returnJsonResponse(true, 'Business updated successfully.', []);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    /**
     * Search nearby businesses
     */
public function getBusinessType(Request $request)
{
    $validator = Validator::make($request->all(), [
        "latitude" => "required|numeric",
        "longitude" => "required|numeric",
        "business_type" => "required|string",
    ]);

    if ($validator->fails()) {
        return $this->returnJsonResponse(false, 'Validation failed.', [
            'errors' => $validator->errors()->toArray()
        ]);
    }

    $latitude = $request->latitude;
    $longitude = $request->longitude;
    $businessType = strtolower($request->business_type);
    $radius = 50; // increased from 10 km to 50 km

    try {
        $businesses = Business::select(
            "*",
            DB::raw("(6371 * acos(
                cos(radians(?)) *
                cos(radians(latitude)) *
                cos(radians(longitude) - radians(?)) +
                sin(radians(?)) *
                sin(radians(latitude))
            )) AS distance")
        )
        ->addBinding([$latitude, $longitude, $latitude], 'select')
        ->whereRaw('LOWER(business_type) = ?', [$businessType])
        ->having('distance', '<=', $radius)
        ->orderBy('distance', 'asc')
        ->get();

        return $this->returnJsonResponse(true, 'Success', [
            'business_type' => $businessType,
            'businesses' => $businesses
        ]);
    } catch (\Exception $exception) {
        Log::error($exception->getMessage());
        return $this->returnJsonResponse(false, $exception->getMessage(), []);
    }
}

    /**
     * Get businesses by type
     */
    public function get_business_type($business_type)
    {
        try {
            $businesses = Business::where('business_type', $business_type)->get();
            return $this->returnJsonResponse(true, 'Success', ['businesses' => $businesses]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }
}