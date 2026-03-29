<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceProvider;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Traits\Users;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ServiceProviderController extends Controller
{
    use Users;
    /**
     * Display a listing of the resource.
     *
     * @return JsonResponse
     */
    public function index()
    {
        //TODO add pagination
        //TODO add filters to this method for:
        //service
        //specialty

        try {

            $providers = ServiceProvider::with('services', 'user', 'specialty.category')->get();

            $data = [
                'providers' => $providers
            ];

            return $this->returnJsonResponse(true, 'Success', $data);

        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
     
public function store(Request $request)
{
    try {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|min:3',
            'last_name' => 'required|min:3',
            'phone' => 'required',
            'specialty_id' => 'required',
            'qualification' => 'required',
            'reg_number' => 'required',
            'board_status' => 'required',
            'current_hospital' => 'required',
            'bio' => 'required',
            'cost' => 'required',
            'services' => 'required|array'
        ]);

        if ($validator->fails()) {
            return $this->returnJsonResponse(false, 'Validation failed.', [
                'errors' => $validator->errors()->toArray()
            ]);
        }

        $userData = [
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'phone' => $request->phone,
            'password' => null,
        ];

        $user = $this->getOrCreateUser($userData);

        if (!$user) {
            return $this->returnJsonResponse(false, 'Failed to create user.', []);
        }

        $existingProvider = ServiceProvider::where('user_id', $user->id)->first();

        if ($existingProvider) {
            return $this->returnJsonResponse(false, 'Provider already exists for this user.', []);
        }

        $serviceProviderDetails = $request->except(['services', 'password']);
        $serviceProviderDetails['user_id'] = $user->id;

        $serviceProvider = ServiceProvider::create($serviceProviderDetails);

        if ($serviceProvider) {
            $serviceProvider->services()->sync($request->services);

            return $this->returnJsonResponse(true, 'Success', []);
        }

        return $this->returnJsonResponse(false, 'Something went wrong', []);
    } catch (\Exception $exception) {
        Log::error($exception->getMessage());
        Log::error($exception->getTraceAsString());

        return $this->returnJsonResponse(false, $exception->getMessage(), []);
    }
}

    /**
     * Display the specified resource.
     *
     * @param $id
     * @return JsonResponse
     */
    public function show($id)
    {
        try {

            $liveStatuses = ['NEW', 'ACCEPTED', 'STARTED', 'PENDING'];

            $serviceProvider = ServiceProvider::with(['user', 'specialty', 'services','requests.service', 'reviews', 'requests' => function($q) use($liveStatuses) {
                $q->whereIn('service_requests.status', $liveStatuses);
                $q->where('service_requests.user_id', Auth::id());
            }])
            ->findOrFail($id);

            $data = [
                'provider' => $serviceProvider
            ];

            return $this->returnJsonResponse(true, 'Success', $data);

        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param Service $service
     * @return Response
     */
    public function edit(Service $service)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {

            $serviceProvider = ServiceProvider::with('user')->findOrFail($id);

            if($serviceProvider->update($request->all())) {

                if($request->has('services')) {
                    //sync the services provided
                    $serviceProvider->services()->sync($request->get('services'));
                }

                $userDetails = null;
                if($request->has('first_name')) {
                    $userDetails['first_name'] = $request->get('first_name');
                }
                if($request->has('last_name')) {
                    $userDetails['last_name'] = $request->get('last_name');
                }
                if($request->has('picture')) {
                    $userDetails['picture'] = $request->get('picture');
                }

                if($userDetails != null) {
                    //update the user
                    $serviceProvider->user()->update($userDetails);
                }

                $serviceProvider->refresh();

                return $this->returnJsonResponse(true, 'Success', ['provider' => $serviceProvider]);
            } else {
                return $this->returnJsonResponse(false, "Something went wrong", []);
            }

        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param ServiceProvider $service
     * @return Response
     */
    public function destroy(ServiceProvider $service)
    {
        //
    }

    /**
     * Search for resources nearby
     *
     * @param $name
     * @return JsonResponse
     */
    public function searchByName($name)
    {
        try {
            $searchTerm = preg_replace("/[^A-Za-z0-9 ]/", '', $name);

            $serviceProviders = User::whereHas('serviceProvider', function($q) use ($searchTerm) {
                $q->where('first_name', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('last_name', 'LIKE', '%'.$searchTerm.'%');
            })->orWhereHas('ambulance', function($q) use ($searchTerm) {
                $q->where('first_name', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('last_name', 'LIKE', '%'.$searchTerm.'%');
            })->get();

            return $this->returnJsonResponse(true, 'Success', ["providers" => $serviceProviders]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            Log::error($exception->getTraceAsString());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    /**
     * Search for resources nearby
     *
     * @param Request $request
     * @return JsonResponse
     */
  public function searchNearby(Request $request)
{
    try {

        $validator = Validator::make($request->all(), [
            "latitude" => "required|numeric",
            "longitude" => "required|numeric",
            "service" => "required|string",
            "specialty" => "nullable|integer",
        ]);

        if ($validator->fails()) {
            return $this->returnJsonResponse(false, 'Validation failed.', [
                "errors" => $validator->errors()->toArray()
            ]);
        }

        $latitude = $request->latitude;
        $longitude = $request->longitude;
        $serviceKey = $request->service;
        $specialtyId = $request->specialty;
        $radius = 50; // km

        $query = ServiceProvider::query()
            ->with(['user', 'specialty', 'services'])
            ->where('available', 1)

            ->when($serviceKey, function ($query) use ($serviceKey) {
                $query->whereHas('services', function ($q) use ($serviceKey) {
                    $q->where('key', $serviceKey);
                });
            })

            ->when($specialtyId, function ($query) use ($specialtyId) {
                $query->where('specialty_id', $specialtyId);
            })

            ->selectRaw(
                "id, user_id, specialty_id, company_name, address, latitude, longitude, cost, bio, available,
                (6371 * acos(
                    cos(radians(?)) * cos(radians(latitude)) *
                    cos(radians(longitude) - radians(?)) +
                    sin(radians(?)) * sin(radians(latitude))
                )) AS distance",
                [$latitude, $longitude, $latitude]
            )
            ->having('distance', '<', $radius)
            ->orderBy('distance', 'asc')
            ->limit(150);

        $providers = $query->get();

        return $this->returnJsonResponse(true, 'Success', [
            "providers" => $providers
        ]);

    } catch (\Exception $exception) {

        \Log::error('searchNearby API error: ' . $exception->getMessage());

        return $this->returnJsonResponse(false, $exception->getMessage(), []);
    }
}
/**
 * Get upcoming requests pending
 */
public function getUpcomingRequests()
{
    try {
        $provider = Auth::user()->serviceProvider;

        if (!$provider) {
            return $this->returnJsonResponse(false, 'Service provider profile not found.', []);
        }

        $requests = ServiceRequest::with([
                'user',             // patient
                'provider.user',    // service provider
                'provider.specialty',
                'service'
            ])
            ->where('service_provider_id', $provider->id)
            ->whereIn('status', ['NEW', 'ACCEPTED'])
            ->orderBy('date', 'asc')
            ->orderBy('created_at', 'asc')
            ->limit(2)
            ->get();

        return $this->returnJsonResponse(true, 'Success', [
            'requests' => $requests
        ]);

    } catch (\Exception $exception) {
        Log::error($exception->getMessage());
        return $this->returnJsonResponse(false, $exception->getMessage(), []);
    }
}

/**
 * Get live requests
 */
public function getLiveRequest()
{
    try {
        $provider = Auth::user()->serviceProvider;

        if (!$provider) {
            return $this->returnJsonResponse(false, 'Service provider profile not found.', []);
        }

        $liveStatuses = ['ACCEPTED', 'STARTED'];

        $request = ServiceRequest::with([
                'user',             // patient
                'provider.user',    // service provider
                'provider.specialty',
                'service'
            ])
            ->where('service_provider_id', $provider->id)
            ->whereIn('status', $liveStatuses)
            ->orderBy('date', 'asc')
            ->orderBy('created_at', 'asc')
            ->first();

        return $this->returnJsonResponse(true, 'Success', [
            'request' => $request
        ]);

    } catch (\Exception $exception) {
        Log::error($exception->getMessage());
        return $this->returnJsonResponse(false, $exception->getMessage(), []);
    }
}

/**
 * Get all requests for this service provider
 */
public function getRequests(Request $request)
{
    try {
        $provider = Auth::user()->serviceProvider;

        if (!$provider) {
            return $this->returnJsonResponse(false, 'Service provider profile not found.', []);
        }

        $requestQuery = ServiceRequest::with([
                'user',             // patient
                'provider.user',    // service provider
                'provider.specialty',
                'service'
            ])
            ->where('service_provider_id', $provider->id);

        if ($request->has('service')) {
            $service = Service::where('key', $request->get('service'))->first();
            if ($service) {
                $requestQuery->where('service_id', $service->id);
            }
        }

        if ($request->has('dateFrom') && $request->has('dateTo')) {
            $dateTo = $request->get('dateTo') . ' 23:59:59';
            $requestQuery->whereBetween('created_at', [
                $request->get('dateFrom'),
                $dateTo
            ]);
        }

        $requests = $requestQuery
            ->orderBy('date', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        return $this->returnJsonResponse(true, 'Success', [
            'requests' => $requests
        ]);

    } catch (\Exception $exception) {
        Log::error($exception->getMessage());
        return $this->returnJsonResponse(false, $exception->getMessage(), []);
    }
}

    
// Toggle availability
public function updateAvailability(Request $request, ServiceProvider $provider)
{
    $request->validate([
        'available' => 'required|boolean',
    ]);

    // ✅ Use the real DB column name
    $provider->available = $request->available;
    $provider->save();

    return response()->json([
        'status' => true,
        'message' => 'Availability updated',
        'data' => [
            'available' => (bool) $provider->available,
        ],
    ]);
}

// ======================== Consultation Actions (Provider-Scoped) =======================

// Accept request
public function acceptRequest(ServiceProvider $provider, $requestId)
{
    try {
        $request = ServiceRequest::where('id', $requestId)
            ->where('service_provider_id', $provider->id)
            ->firstOrFail();

        $request->status = 'ACCEPTED';
        $request->save();

        return response()->json([
            'status' => true,
            'message' => 'Request accepted',
            // ✅ Convert model to array to ensure valid JSON
            'data' => ['request' => $request->toArray()],
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage()
        ], 400);
    }
}

// Cancel request
public function cancelRequest(ServiceProvider $provider, $requestId)
{
    try {
        $request = ServiceRequest::where('id', $requestId)
            ->where('service_provider_id', $provider->id)
            ->firstOrFail();

        $request->status = 'CANCELED';
        $request->save();

        return response()->json([
            'status' => true,
            'message' => 'Request canceled',
            'data' => ['request' => $request->toArray()],
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage()
        ], 400);
    }
}

// Refer request
public function referRequest(ServiceProvider $provider, $requestId)
{
    try {
        $request = ServiceRequest::where('id', $requestId)
            ->where('service_provider_id', $provider->id)
            ->firstOrFail();

        $request->status = 'REFERRED';
        $request->save();

        return response()->json([
            'status' => true,
            'message' => 'Request referred',
            'data' => ['request' => $request->toArray()],
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage()
        ], 400);
    }
}

//=============================start=================================
// Start request
public function startRequest(ServiceProvider $provider, $requestId)
{
    try {
        $request = ServiceRequest::where('id', $requestId)
            ->where('service_provider_id', $provider->id)
            ->firstOrFail();

        if ($request->status !== 'ACCEPTED') {
            return response()->json([
                'status' => false,
                'message' => 'Cannot start this request'
            ], 400);
        }

        $request->update([
            'status' => 'STARTED',
            'started_at' => now(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Request started',
            'data' => ['request' => $request->fresh()->toArray()],
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage()
        ], 400);
    }
}

//=============================================finish==================================================
// Finish request
public function finishRequest(ServiceProvider $provider, $requestId)
{
    try {
        $request = ServiceRequest::where('id', $requestId)
            ->where('service_provider_id', $provider->id)
            ->firstOrFail();

        if ($request->status !== 'STARTED') {
            return response()->json([
                'status' => false,
                'message' => 'Cannot finish this request'
            ], 400);
        }

        $request->update([
            'status' => 'FINISHED',
            'ended_at' => now(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Request finished',
            'data' => ['request' => $request->fresh()->toArray()],
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage()
        ], 400);
    }
}

//    /**
//     * Remove the specified resource from storage.
//     *
//     * @param Request $request
//     * @return Response
//     */
//    public function search(Request $request)
//    {
//        $radius = 400;
//
//        //service
//        //specialty
//
//        /*
//         * replace 6371000 with 6371 for kilometer and 3956 for miles
//         */
//        $restaurants = ServiceProvider::selectRaw("id, name, address, latitude, longitude, rating, zone ,
//                         ( 6371000 * acos( cos( radians(?) ) *
//                           cos( radians( latitude ) )
//                           * cos( radians( longitude ) - radians(?)
//                           ) + sin( radians(?) ) *
//                           sin( radians( latitude ) ) )
//                         ) AS distance", [$latitude, $longitude, $latitude])
//            ->where('active', '=', 1)
//            ->having("distance", "<", $radius)
//            ->orderBy("distance",'asc')
//            ->offset(0)
//            ->limit(20)
//            ->get();
//
//        return $restaurants;
//
//        //perform the search
//    }
}

