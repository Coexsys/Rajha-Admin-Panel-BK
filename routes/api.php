<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ManageUsersController;
use App\Http\Controllers\HolidaysController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\ZohoController;
use App\Http\Controllers\LicenseController;
use App\Http\Controllers\TokenValidationController;
use App\Http\Controllers\CompanyController;




/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });
Route::get('/welcome', function () {
    return "welcome";
});
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/signup', [AuthController::class, 'signup']);
Route::post('/send-otp', [AuthController::class, 'sendOtp']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/api/logout',  [AuthController::class, 'logout']);
Route::get('/validate-token', [TokenValidationController::class, 'validateToken']);



Route::middleware('auth:api')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::get('/user/details', [AuthController::class, 'getUserDetails']);
    Route::post('/company_logo_upload', [CompanyController::class, 'store']);


    // Route::get('/validate-token', [TokenValidationController::class, 'validateToken']);
});
Route::post('/upload', [ManageUsersController::class, 'upload']);

Route::middleware('auth:api')->group( function () {
    Route::get('manage_users', [ManageUsersController::class, 'index']);
    Route::post('manage_users', [ManageUsersController::class, 'save']);
    Route::post('manage_users/edit', [ManageUsersController::class, 'update']);
    Route::post('manage_users/send-otp', [ManageUsersController::class, 'sendOtp']);
    Route::get('get_user_subscription_data/{id}',[ManageUsersController::class, 'getUserSubscriptionData']);
    Route::post('set_user_subscription_data',[ManageUsersController::class, 'updateUserSubscription']);


    Route::get('holidays/{year?}', [HolidaysController::class, 'index']);
    Route::post('holidays', [HolidaysController::class, 'save']);
    Route::post('holidays/edit/{id}', [HolidaysController::class, 'update']);
    Route::delete('holidays/delete/{id}', [HolidaysController::class, 'destroy']);

    Route::get('/licenses', [LicenseController::class, 'index']); // Get license details
    Route::get('/get-next-payment-details', [LicenseController::class, 'getNextPaymentDetails']); 
    Route::post('/buy_new_licenses',[LicenseController::class, 'buy']);
    Route::post('/remove_licenses',[LicenseController::class, 'remove']);
    Route::post('/get_subscription_plan_detials', [LicenseController::class, 'getSubscriptionDetails']);
    Route::post('/subscription/update', [LicenseController::class, 'updateSubscription']);





    Route::get('support', [SupportController::class, 'index']);
    Route::post('support', [SupportController::class, 'save']);

});
Route::get('/access-token', [ZohoController::class, 'getAccessToken']); // To handle OAuth callback

Route::get('/plans', [ZohoController::class, 'showPlans']);
Route::get('/subscriptions', [ZohoController::class, 'showSubscriptions']);



