<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CONTROLLERS
|--------------------------------------------------------------------------
*/
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ServiceProviderController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\SpecialtyController;
use App\Http\Controllers\AmbulanceController;
use App\Http\Controllers\AmbulanceRequestController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\GenericController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\UserInsuranceApplicationController;
use App\Http\Controllers\PackageInfoController;
use App\Http\Controllers\ApplicationController;

/*
|--------------------------------------------------------------------------
| AUTH USER
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| API V1
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | AUTH (MOBILE)
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'loginByPhone']);
        Route::post('register', [AuthController::class, 'register']);
        Route::post('verify-phone', [AuthController::class, 'verifyPhone']);
        Route::post('check-number', [AuthController::class, 'checkNumber']);
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
        Route::post('set-password', [AuthController::class, 'setPassword']);
    });

    /*
    |--------------------------------------------------------------------------
    | ADMIN AUTH
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin/auth')->group(function () {
        Route::post('login', [AuthController::class, 'loginByEmail']);
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
    });

    /*
    |--------------------------------------------------------------------------
    | PROTECTED ROUTES
    |--------------------------------------------------------------------------
    */
    Route::middleware('auth:sanctum')->group(function () {

        /*
        |--------------------------------------------------------------------------
        | SERVICE PROVIDERS
        |--------------------------------------------------------------------------
        */
        Route::get('service-providers/{id}', [ServiceProviderController::class, 'show']);

        /*
        |--------------------------------------------------------------------------
        | SERVICE REQUESTS (PATIENT)
        |--------------------------------------------------------------------------
        */
        Route::prefix('service-requests')->group(function () {
            Route::get('/', [ServiceRequestController::class, 'getPatientRequests']);
            Route::get('{id}', [ServiceRequestController::class, 'getRequest']);
            Route::post('/', [ServiceRequestController::class, 'store']);
            Route::post('review/{id}', [ServiceRequestController::class, 'postReview']);
            Route::post('refer/{id}', [ServiceRequestController::class, 'refer']);
            Route::get('live', [ServiceRequestController::class, 'getPatientLiveRequest']);
            Route::get('upcoming', [ServiceRequestController::class, 'getPatientUpcomingRequest']);
        });

        /*
        |--------------------------------------------------------------------------
        | 🔥 UNIVERSAL SERVICE REQUESTS (NEW)
        |--------------------------------------------------------------------------
        */
        Route::get('all-service-requests', [ServiceRequestController::class, 'getAllRequests']);

        /*
        |--------------------------------------------------------------------------
        | PATIENT PROFILE
        |--------------------------------------------------------------------------
        */
        Route::prefix('patient')->group(function () {

            Route::post('set-device-token', [AuthController::class, 'setDeviceToken']);
            Route::post('update-profile', [AuthController::class, 'updateProfile']);
            Route::post('file-upload', [UserController::class, 'fileUpload']);

            Route::prefix('insurance')->group(function () {
                Route::post('apply/{user_id}/{business_id}', [UserInsuranceApplicationController::class, 'apply']);
                Route::post('application_verification/{application_id}', [UserInsuranceApplicationController::class, 'application_verification']);
            });

            Route::post('applications', [ApplicationController::class, 'store']);
            Route::get('applications', [ApplicationController::class, 'getAllApplications']);
            Route::get('applications/{id}', [ApplicationController::class, 'getApplicationById']);
            Route::put('applications/{id}', [ApplicationController::class, 'update']);
        });

        /*
        |--------------------------------------------------------------------------
        | PROVIDER
        |--------------------------------------------------------------------------
        */
        Route::prefix('provider')->group(function () {

            Route::post('update-service-provider', [AuthController::class, 'updateServiceProviderProfile']);

            Route::put('service-providers/{provider}/availability', [ServiceProviderController::class, 'updateAvailability']);

            Route::prefix('service-requests')->group(function () {
                Route::get('/', [ServiceRequestController::class, 'index']);
                Route::get('live', [ServiceRequestController::class, 'getLiveRequest']);
                Route::get('upcoming', [ServiceRequestController::class, 'getUpcomingRequest']);
            });

            Route::post('service-providers/{provider}/accept-request/{request}', [ServiceProviderController::class, 'acceptRequest']);
            Route::post('service-providers/{provider}/start-request/{request}', [ServiceProviderController::class, 'startRequest']);
            Route::post('service-providers/{provider}/finish-request/{request}', [ServiceProviderController::class, 'finishRequest']);
            Route::post('service-providers/{provider}/cancel-request/{request}', [ServiceProviderController::class, 'cancelRequest']);
            Route::post('service-providers/{provider}/refer-request/{request}', [ServiceProviderController::class, 'referRequest']);

            Route::get('service-providers/search/{name}', [ServiceProviderController::class, 'searchByName']);
            Route::post('service-providers/search-nearby', [ServiceProviderController::class, 'searchNearby']);
        });

        /*
        |--------------------------------------------------------------------------
        | PRODUCTS
        |--------------------------------------------------------------------------
        */
        Route::prefix('products')->group(function () {
            Route::get('shop_products/{business_id}', [ProductController::class, 'get_business_products']);
            Route::post('shop_products/{business_id}', [ProductController::class, 'business_create_product']);
            Route::post('shop_products/{business_id}/{product_id}', [ProductController::class, 'business_update_product']);
            Route::delete('shop_products/{business_id}/{product_id}', [ProductController::class, 'business_delete_product']);

            Route::post('delete_stock', [ProductController::class, 'delete_stock']);
            Route::get('business_most_requested_products/{business_id}', [ProductController::class, 'business_most_requested_products']);
            Route::get('business_out_of_stock_products/{business_id}', [ProductController::class, 'business_out_of_stock_products']);
            Route::get('get_product_stocks/{business_id}/{product_id}', [ProductController::class, 'get_product_stocks']);
        });

        /*
        |--------------------------------------------------------------------------
        | AMBULANCES
        |--------------------------------------------------------------------------
        */
        Route::prefix('ambulances')->group(function () {
            Route::get('requests', [AmbulanceController::class, 'getRequests']);
            Route::get('live-request', [AmbulanceController::class, 'getLiveRequest']);
            Route::get('upcoming-requests', [AmbulanceController::class, 'getUpcomingRequests']);
            Route::post('search-nearby', [AmbulanceController::class, 'searchNearby']);

            Route::get('{ambulance}', [AmbulanceController::class, 'show']);
            Route::post('/', [AmbulanceController::class, 'store']);
            Route::put('{ambulance}', [AmbulanceController::class, 'update']);
            Route::delete('{ambulance}', [AmbulanceController::class, 'destroy']);
        });

        Route::resource('ambulance-requests', AmbulanceRequestController::class);
        Route::post('ambulance-requests/review/{id}', [AmbulanceRequestController::class, 'postReview']);

        /*
        |--------------------------------------------------------------------------
        | BUSINESSES
        |--------------------------------------------------------------------------
        */
        Route::post('businesses/search-nearby', [BusinessController::class, 'getBusinessType']);
        Route::get('businesses/{business_type}', [BusinessController::class, 'get_business_type']);
        Route::resource('businesses', BusinessController::class);

        /*
        |--------------------------------------------------------------------------
        | PACKAGE INFO
        |--------------------------------------------------------------------------
        */
        Route::post('package-info', [PackageInfoController::class, 'uploadPackageInfo']);
        Route::get('package-info', [PackageInfoController::class, 'getAllPackageInfo']);

        /*
        |--------------------------------------------------------------------------
        | GENERAL DATA
        |--------------------------------------------------------------------------
        */
        Route::get('categories', [CategoryController::class, 'index']);
        Route::get('specialties', [SpecialtyController::class, 'index']);

        /*
        |--------------------------------------------------------------------------
        | ADMIN
        |--------------------------------------------------------------------------
        */
        Route::prefix('admin')->middleware('auth:sanctum')->group(function () {

    Route::post('reports/summary', [ReportsController::class, 'summary']);

    Route::prefix('users')->group(function () {
        Route::get('all', [UserController::class, 'index']);
        Route::post('create', [UserController::class, 'createUser']);
        Route::post('create-admin', [UserController::class, 'createAdmin']);
    });

    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('specialties', SpecialtyController::class);
    Route::apiResource('services', ServiceController::class);
    Route::apiResource('service-providers', ServiceProviderController::class);
    Route::apiResource('ambulances', AmbulanceController::class);
    Route::apiResource('businesses', BusinessController::class);
    Route::apiResource('service-requests', ServiceRequestController::class);
    Route::apiResource('generics', GenericController::class);
    Route::apiResource('brands', BrandController::class);

    Route::get('products', [ProductController::class, 'index']);
    Route::post('products', [ProductController::class, 'store']);
    Route::get('products/{id}', [ProductController::class, 'show']);
    Route::post('products/{id}', [ProductController::class, 'update']);

    Route::get('all-service-requests', [ServiceRequestController::class, 'getAllRequests']);
});
    });
});