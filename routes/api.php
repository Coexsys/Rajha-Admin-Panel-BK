<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SignUpController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ManageUsersController;
use App\Http\Controllers\HolidaysController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\ZohoController;
use App\Http\Controllers\LicenseController;
use App\Http\Controllers\TokenValidationController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UserController;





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
Route::post('/register', [SignUpController::class, 'register']);
Route::post('/signup', [SignUpController::class, 'signup']);
Route::post('/promotion-signup', [SignUpController::class, 'promotionSignUp']);
Route::post('/auth/login', [LoginController::class, 'login']);
Route::post('/auth/login/verify-otp', [LoginController::class, 'verifyLoginOTP']);
Route::post('/auth/login/resend-otp', [LoginController::class, 'resendOTP']);
Route::post('/auth/check', [LoginController::class, 'checkAuth']);
Route::post('/send-otp', [LoginController::class, 'sendOtp']);
Route::get('/check-user-status/{id}', [LoginController::class, 'checkUserStatus']);
Route::post('/verify-otp', [LoginController::class, 'verifyOtp']);
Route::post('/reset-password', [LoginController::class, 'resetPassword']);
// Route::post('/api/logout',  [LoginController::class, 'logout']);
Route::get('/validate-token', [TokenValidationController::class, 'validateToken']);



Route::middleware('auth:api')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout']);
    Route::get('/user', [LoginController::class, 'user']);
    Route::get('/user/details', [LoginController::class, 'getUserDetails']);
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
    Route::post('delete_user_subscription_data',[ManageUsersController::class, 'deleteUserSubscription']);
    Route::post('send_company_close_account_request',[CompanyController::class, 'closeCompany']);


    Route::get('holidays/{year?}', [HolidaysController::class, 'index']);
    Route::post('holidays', [HolidaysController::class, 'save']);
    Route::post('holidays/edit/{id}', [HolidaysController::class, 'update']);
    Route::delete('holidays/delete/{id}', [HolidaysController::class, 'destroy']);

    Route::post('/upgrade-subscription', [SubscriptionController::class, 'updateSubscription'])->name('upgrade.subscription');
    Route::get('/hostedpage/{id}', [SubscriptionController::class, 'fetchHostedPageDetails']);
    Route::post('/update-subscription-card', [SubscriptionController::class, 'updateSubscriptionCard']);


    Route::get('/licenses', [LicenseController::class, 'index']); // Get license details
    Route::get('/get-next-payment-details', [LicenseController::class, 'getNextPaymentDetails']); 
    // Route::post('/update-subscription', [LicenseController::class, 'updateSubscriptionCard'])->name('update.subscription');
    Route::post('/buy_new_licenses',[LicenseController::class, 'buy']);
    Route::post('/remove_licenses',[LicenseController::class, 'remove']);
    Route::post('/get_subscription_plan_detials', [LicenseController::class, 'getSubscriptionDetails']);

    Route::get('support', [SupportController::class, 'index']);
    Route::post('support', [SupportController::class, 'save']);

    Route::prefix('users')->group(function () {
        // Get paginated users list with filters
        Route::get('/', [UserController::class, 'index']);
        
        // Export users data for CSV/Excel
        Route::get('/export', [UserController::class, 'export']);
        
        // Get user statistics
        Route::get('/stats', [UserController::class, 'stats']);
        
        // Get single user details
        Route::get('/{id}', [UserController::class, 'show']);
        
        // Update user details
        Route::put('/{id}', [UserController::class, 'update']);
        Route::patch('/{id}', [UserController::class, 'update']);
        
        // Delete user
        Route::delete('/{id}', [UserController::class, 'destroy']);
    });


});
Route::get('/access-token', [ZohoController::class, 'getAccessToken']); // To handle OAuth callback

Route::get('/plans', [ZohoController::class, 'showPlans']);
Route::get('/get_zoho_plans', [ZohoController::class, 'getUpdatedPlans']);
Route::get('/subscriptions', [ZohoController::class, 'showSubscriptions']);
Route::post('/update-card-details', [SubscriptionController::class, 'updateCardDetails']);
Route::post('/reactivate-subscription', [SubscriptionController::class, 'reactivateSubscription']);





