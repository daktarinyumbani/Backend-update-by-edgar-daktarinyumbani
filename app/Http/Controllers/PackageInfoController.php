<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;


use Illuminate\Support\Facades\Validator;
use App\Models\PackageInfo;
use Illuminate\Support\Facades\Schema;

class PackageInfoController extends Controller
{
    /**
 * Apply for Package Info by the service provider
 * @param Request $request
 * @return JsonResponse
 */
public function uploadPackageInfo(Request $request)
{


    try {

        $validator = Validator::make($request->all(), [
            'benefits' => 'required',
            'id' => 'required',
            'name' => 'required',
            'others' => 'required',
            'provider' => 'required',
            'price' => 'required',
        ]);
      

        if ($validator->fails()) {
            
            $errors = $validator->errors();
    
            return response()->json(['errors' => $errors], 422);
        } else {

          
        $packageInfo = new PackageInfo();
    
      
        $packageInfo->id = $request->id;
        $packageInfo->name = $request->name;
        $packageInfo->benefits = $request->benefits;
        $packageInfo->others = $request->others;
        $packageInfo->provider = $request->provider;
        $packageInfo->price = $request->price;

  
        try {
            // Attempt to save the packageInfo
            $packageInfo->save();

            $dataArray = $packageInfo->toArray();
            $response = [
                'success' => true,
                'message' => 'Data saved successfully',
                'package' => $dataArray
            ];
        
            // Set response headers
            header('Content-Type: application/json');
        
            // Encode the response as JSON and return it
            echo json_encode($response);
        } catch (\Exception $e) {
            echo "Save failed";
          
            echo "Error: " . $e->getMessage();
        }
     
  }
    } catch (\Exception $exception) {
        Log::error($exception->getMessage());
        return $this->returnJsonResponse(false, $exception->getMessage(), []);
    }
}





/**
     * Retrieve all package information.
     *
     * @return JsonResponse
     */
    public function getAllPackageInfo()
    {

        try {
            // Retrieve all package information from the database
            $packageInfos = PackageInfo::all();

            // Check if any package information exists
            if ($packageInfos->isEmpty()) {
                return response()->json(['message' => 'No package information found'], 404);
            }

            // Return the package information as JSON response
            return response()->json($packageInfos, 200);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }




}
