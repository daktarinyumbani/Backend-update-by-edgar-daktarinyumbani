<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Validator;
use App\Models\Application;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function store(Request $request)
    {
        // Validate incoming request data
        $validator = Validator::make($request->all(), [
            'id' => 'nullable|string',
            'firstname' => 'required|string|max:255',
            'middlename' => 'nullable|string|max:255',
            'sirname' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string|max:255',
            'package' => 'required|string|max:255',
            'payment' => 'boolean',
            'verify' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            // Create a new application using the validated data
            $application = new Application();
            $application->id = $request->id;
            $application->firstname = $request->firstname;
            $application->middlename = $request->middlename;
            $application->sirname = $request->sirname;
            $application->phone = $request->phone;
            $application->address = $request->address;
            $application->package = $request->package;
            $application->payment = $request->payment;
            $application->verify = $request->verify;
            $application->save();

            // Optionally, return a response
            return response()->json(['message' => 'Application created successfully', 'application' => $application], 201);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }



     /**
     * Retrieve all applications.
     *
     * @return JsonResponse
     */
    public function getAllApplications()
    {
        try {
            // Retrieve all applications from the database
            $applications = Application::all();

            // Return the applications as JSON response
            return response()->json($applications, 200);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


 /**
     * Retrieve an application by ID.
     *
     * @param  string  $id
     * @return JsonResponse
     */
    public function getApplicationById($id)
    {
        try {
            // Retrieve the application by ID from the database
            $application = Application::find($id);

            // Check if the application exists
            if (!$application) {
                return response()->json(['message' => 'Application not found'], 404);
            }

            // Return the application as JSON response
            return response()->json($application, 200);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


  
     /**
     * Update application data.
     *
     * @param  Request  $request
     * @param  string  $id
     * @return JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            // Find the application by ID
            $application = Application::find($id);

            // Check if the application exists
            if (!$application) {
                return response()->json(['message' => 'Application not found'], 404);
            }

            // Validate incoming request data
            $validator = Validator::make($request->all(), [
                'firstname' => 'string|max:255',
                'middlename' => 'nullable|string|max:255',
                'sirname' => 'string|max:255',
                'phone' => 'string|max:20',
                'address' => 'string|max:255',
                'package' => 'string|max:255',
                'payment' => 'boolean',
                'verify' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            // Update application data with validated request data
            $application->update($validator->validated());

            // Optionally, return a response
            return response()->json(['message' => 'Application updated successfully', 'application' => $application], 200);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
}
