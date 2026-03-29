<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceProvider;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\NewRequest;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ServiceRequestController extends Controller
{
    // ================= Helper =================
    private function getAuthProvider()
    {
        $provider = Auth::user()->serviceProvider;
        if (!$provider) {
            throw new \Exception('User is not a service provider');
        }
        return $provider;
    }

    public function returnJsonResponse($status, $message, $data = [])
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'data' => $data
        ]);
    }

    // ================= Public / Admin Fetch =================
    public function all()
    {
        try {
            $requests = ServiceRequest::with('user', 'serviceProvider.user', 'serviceProvider.specialty', 'service', 'review')->get();
            return $this->returnJsonResponse(true, 'Success', ['requests' => $requests]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    public function getProviderById($id)
    {
        try {
            $provider = ServiceProvider::with('user', 'specialty', 'services')->findOrFail($id);
            return $this->returnJsonResponse(true, 'Success', ['provider' => $provider]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    // ================= Logged-in Provider Requests =================
    public function index()
    {
        try {
            $provider = $this->getAuthProvider();

            $requests = ServiceRequest::with(
                'user',
                'serviceProvider.user',
                'serviceProvider.specialty',
                'service'
            )->where('service_provider_id', $provider->id)->get();

            return $this->returnJsonResponse(true, 'Success', ['requests' => $requests]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    public function getLiveRequest()
    {
        try {
            $provider = $this->getAuthProvider();
            $liveStatuses = ['NEW', 'ACCEPTED', 'STARTED', 'PENDING'];

            $request = ServiceRequest::with('user', 'serviceProvider.user', 'serviceProvider.specialty', 'service')
                ->where('service_provider_id', $provider->id)
                ->whereIn('status', $liveStatuses)
                ->orderBy("date", 'desc')
                ->first();

            return $this->returnJsonResponse(true, 'Success', ['request' => $request]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    public function getUpcomingRequest()
    {
        try {
            $provider = $this->getAuthProvider();

            $requests = ServiceRequest::with('user', 'serviceProvider.user', 'serviceProvider.specialty', 'service')
                ->where('service_provider_id', $provider->id)
                ->orderBy("date", 'asc')
                ->limit(1)
                ->get();

            return $this->returnJsonResponse(true, 'Success', ['requests' => $requests]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

   public function store(Request $request)
{
    Log::error('AUTH USER', [
    'id' => Auth::id(),
    'user' => Auth::user(),
]);
    try {
        $validator = Validator::make($request->all(), [
            "service_provider_id" => "required|exists:service_providers,id",
            "service_id"          => "required|exists:services,id",
            "date"                => "required|date",
        ]);

        if ($validator->fails()) {
            Log::error('Validation failed', $validator->errors()->toArray());
            return $this->returnJsonResponse(
                false,
                'Validation failed.',
                ["errors" => $validator->errors()]
            );
        }

        // ✅ ONLY pick fields we need (no mass assignment risk)
        $requestDetails = [
            'service_provider_id' => $request->get('service_provider_id'),
            'service_id'          => $request->get('service_id'),
            'date'                => Carbon::parse($request->get('date'))->format('Y-m-d H:i:s'),
            'user_id'             => Auth::id(),
        ];

        $serviceRequest = ServiceRequest::create($requestDetails);

        if (!$serviceRequest) {
            Log::error('ServiceRequest creation failed', $requestDetails);
            return $this->returnJsonResponse(false, "Something went wrong", []);
        }

        // 🔔 Keep notification logic EXACTLY as before
        $serviceProvider = ServiceProvider::with('user')
            ->find($request->get('service_provider_id'));

        if ($serviceProvider && $serviceProvider->user) {
            $serviceProvider->user->notify(
                new NewRequest(User::find(Auth::id()))
            );
        }

        return $this->returnJsonResponse(true, 'Success', [
            'request' => $serviceRequest
        ]);

    } catch (\Exception $exception) {
        Log::error('ServiceRequest store exception', [
            'message' => $exception->getMessage(),
            'line'    => $exception->getLine(),
            'file'    => $exception->getFile(),
        ]);

        return $this->returnJsonResponse(false, $exception->getMessage(), []);
    }
}

    public function show($id)
    {
        try {
            $request = ServiceRequest::with('user', 'serviceProvider.user', 'serviceProvider.specialty', 'service', 'review')->findOrFail($id);
            return $this->returnJsonResponse(true, 'Success', ['request' => $request]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $serviceRequest = ServiceRequest::findOrFail($id);
            $requestDetails = $request->all();

            if ($request->has('date')) {
                $requestDetails['date'] = Carbon::parse($request->get('date'))->format('Y-m-d H:i:s');
            }

            if ($serviceRequest->update($requestDetails)) {
                return $this->returnJsonResponse(true, 'Success', []);
            } else {
                return $this->returnJsonResponse(false, "Something went wrong", []);
            }
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

public function postReview(Request $request, $id)
{
    try {
        $validator = Validator::make($request->all(), [
            "rating" => "required",
        ]);

        if ($validator->fails()) {
            return $this->returnJsonResponse(false, 'Validation failed.', ["errors" => $validator->errors()->toJson()]);
        }

        $serviceRequest = ServiceRequest::findOrFail($id);
        $review = new Review($request->all());

        if ($serviceRequest->review()->save($review)) {
            // Return updated request for frontend
            return $this->returnJsonResponse(true, 'Success', ['request' => $serviceRequest->load('review')]);
        } else {
            return $this->returnJsonResponse(false, "Something went wrong", []);
        }
    } catch (\Exception $exception) {
        Log::error($exception->getMessage());
        return $this->returnJsonResponse(false, $exception->getMessage(), []);
    }
}

    public function updateAvailability(Request $request, $providerId)
    {
        try {
            $validator = Validator::make($request->all(), [
                'is_available' => 'required|boolean',
            ]);

            if ($validator->fails()) {
                return $this->returnJsonResponse(false, 'Validation failed.', ["errors" => $validator->errors()]);
            }

            $provider = ServiceProvider::findOrFail($providerId);
            $provider->is_available = $request->get('is_available');
            $provider->save();

            return $this->returnJsonResponse(true, 'Availability updated', ['is_available' => $provider->is_available]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }

    public function refer(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                "service_provider_id" => "required",
            ]);

            if ($validator->fails()) {
                return $this->returnJsonResponse(false, 'Validation failed.', ["errors" => $validator->errors()->toJson()]);
            }

            $user = User::with('serviceProvider', 'ambulance')->findOrFail($request->get('service_provider_id'));
            if (!$user->serviceProvider()->exists()) {
                return $this->returnJsonResponse(false, 'No service provider found.', []);
            }

            $serviceRequest = ServiceRequest::findOrFail($id);
            $serviceRequest->service_provider_id = $user->serviceProvider->id;

            if ($serviceRequest->save()) {
                $user->notify(new NewRequest());
                return $this->returnJsonResponse(true, 'Success', []);
            } else {
                return $this->returnJsonResponse(false, "Something went wrong", []);
            }
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }
    
    //=========================================================get patient=======================================
    
    public function getPatientRequests(Request $request)
{
    try {
        $user = $request->user(); // authenticated patient

        $requests = ServiceRequest::with(
            'serviceProvider.user',
            'serviceProvider.specialty',
            'service',
            'review'
        )
        ->where('user_id', $user->id)
        ->orderBy('date', 'desc')
        ->get();

        return $this->returnJsonResponse(true, 'Success', ['requests' => $requests]);
    } catch (\Exception $exception) {
        Log::error('getPatientRequests exception', [
            'message' => $exception->getMessage(),
            'line' => $exception->getLine(),
            'file' => $exception->getFile(),
        ]);
        return $this->returnJsonResponse(false, $exception->getMessage(), []);
    }
}


//===================================================detail per patient=======================================================================================

public function getRequest($id)
{
    try {
        $request = ServiceRequest::with(
            'user',
            'serviceProvider.user',
            'serviceProvider.specialty',
            'service',
            'review'
        )->findOrFail($id);

        return $this->returnJsonResponse(true, 'Success', ['request' => $request]);
    } catch (\Exception $exception) {
        \Log::error($exception->getMessage());
        return $this->returnJsonResponse(false, $exception->getMessage(), []);
    }
}

//================================================ All Request =======================================================================
public function getAllRequests(Request $request)
{
    try {
        $requests = ServiceRequest::with(
            'user',
            'serviceProvider.user',
            'serviceProvider.specialty',
            'service',
            'review'
        )
        ->latest()
        ->get();

        return response()->json([
            'status' => true,
            'message' => 'Requests fetched successfully',
            'data' => $requests
        ]);
    } catch (\Exception $e) {
        \Log::error('getAllRequests exception', [
            'message' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile(),
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Failed to fetch requests',
            'data' => [],
            'error' => $e->getMessage()
        ], 500);
    }
}

}