<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\BaseController as BaseController;
use App\Models\CxsUser;
use Validator;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use DateTimeZone;
use Illuminate\Support\Facades\Mail;  // Import the Mail facade
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Mail\SendOtpMail;
use App\Mail\LicenseRequestMail;
use Auth;
use DB;
use Log;
use App\Models\License;
use App\Models\Company;
use App\Services\ZohoService;


class ManageUsersController extends BaseController
{
    protected $zohoService;
    public function __construct(ZohoService $zohoService)
    {
        $this->zohoService = $zohoService;
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        // Get logged-in user details
        $user = Auth::user();
        $company_id = $user->company_id;
        $CxsUsers = CxsUser::select('id', 'email', 'user_status', 'company_name', 'user_role', 'full_name', 'image_name', 'creation_date', 'created_by', 'last_updated_by', 'last_update_date', 'user_type', 'last_update_date', 'created_timezone', 'updated_timezone')
            ->where('company_id', $company_id)
            // ->where('user_id', $user->id)
            ->orderBy('id', 'DESC')->get();
        return $CxsUsers;

        // return $this->sendResponse(UsersResource::collection($products), 'Users retrieved successfully.');
    }
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function save(Request $request): JsonResponse
    {
        // Get logged-in user details
        $user = Auth::user();
        $company_id = $user->company_id;
        $company_name = $user->company_name;
        $input = $request->all();

        $validator = Validator::make($input, [
            'full_name' => 'required',
            'email' => 'required|string|email|max:255|unique:cxs_user',
            'image_name' => 'file|mimes:jpg,jpeg,png|max:2048', // max size of 2MB, adjust as necessary
            'user_role' => 'required',
            'user_status' => 'required'

        ]);
        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }
        $path = "";

        // Handle the file upload
        if ($request->hasFile('image_name')) {
            $file = $request->file('image_name');
            $filename = time() . $file->getClientOriginalName(); // Unique filename
            $path = $file->storeAs('', $filename, 'public');  // Store the file in the 'public/uploads' directory
        }
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone

        $currTz = date_default_timezone_get();
        $current_date = Carbon::now($currentTimezone);
        $current_date_time = $current_date->toDateTimeString();
        $input['full_name'] = $request->full_name;
        $input['email'] = $request->email;
        $input['creation_date'] = $current_date_time;
        $input['last_update_date'] = $current_date_time;
        $input['last_updated_by'] = Auth::user()->email;
        $input['image_name'] = $path;
        $input['created_by'] = Auth::user()->email;
        $input['user_role'] = $request->user_role;
        $input['user_status'] = $request->user_status;
        $input['attendance_type'] = '';
        $input['force_reset_flag'] = "Y";
        $input['created_timezone'] = $currTz;
        $input['company_id'] = $company_id;
        $input['company_name'] = $company_name;
        $otp = Str::random(6);  // Generate a 6-character random string
        $input['OTP'] = $otp;

        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors());
        }
        $user = CxsUser::create($input);
        $user->force_reset_flag = "Y";
        $user->save();
        $link = env('UI_URL') . "auth/forgot-password/" . md5($user->id) . "/" . md5(time()) . "/";
        $userDetails = ["id" => $user->id, "OTP" => $otp, "user_email" => $user['email'], "full_name" => $user['full_name'], 'link' => $link];
        // dd($userDetails);
        // Send OTP via email
        try {
            Mail::to($userDetails['user_email'])
                ->cc('kaveri.nagunuri@coexsys.com')
                ->send(new SendOtpMail($userDetails));
            // Optionally, log success or perform other actions
            Log::info("OTP email sent successfully to " . $userDetails['user_email']);
        } catch (\Exception $e) {
            // Handle the error, log it, or notify the admin
            Log::error("Failed to send OTP email to {$user->email}: " . $e->getMessage());
            // Optionally, provide feedback to the user or take alternate actions
            return response()->json([
                'success' => false,
                'message' => 'Unable to send OTP email. Please try again later.',
            ], 500);
        }

        return response()->json(['user' => $user, 'message' => 'User created successfully.']);
    }
    public function update(Request $request): JsonResponse
    {
        $req = $request->all();

        $validator = Validator::make($req, [
            'full_name' => 'required',
            'email' => 'required',
            'id' => 'required'
        ]);
        $path = "";
        // Handle the file upload
        if ($request->hasFile('image_name')) {
            $file = $request->file('image_name');
            $filename = time() . $file->getClientOriginalName(); // Unique filename
            $path = $file->storeAs('', $filename, 'public'); // Store the file in the 'public/uploads' directory
        }
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone

        $currTz = date_default_timezone_get();
        $current_date = Carbon::now($currentTimezone);
        $current_date_time = $current_date->toDateTimeString();

        $request->creation_date = $current_date_time;
        $request->last_update_date = $current_date_time;
        if (isset($request->image_name)) {
            $input['image_name'] = $path;
        }
        if (isset($request->full_name)) {
            $input['full_name'] = $request->full_name;
        }
        if (isset($request->email)) {
            $input['email'] = $request->email;
        }
        if (isset($request->user_role)) {
            $input['user_role'] = $request->user_role;
        }
        if (isset($request->user_status)) {
            $input['user_status'] = $request->user_status;
            if ($input['user_status'] == "Inactive") {
                $this->removeUserSubscriptionOnInactive($request->id);
            }
        }
        $input['last_update_date'] = $current_date_time;
        $input['last_updated_by'] = Auth::user()->email;
        $input['updated_timezone'] = $currTz;

        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors());
        }

        $user = CxsUser::where('id', $request->id)->update($input);
        return response()->json(['message' => 'User updated successfully.']);
    }

    public function removeUserSubscriptionOnInactive($userId)
    {
        $user = CxsUser::find($userId);
        $companyId = $user->company_id;
        // Get user's current subscription plans
        $subscriptions = DB::table('cxs_licensed_products_subscription')->where('user_id', $userId)
            ->where('company_id', $companyId)
            ->get();
        if ($subscriptions) {
            $currentPlanNameArr = $subscriptions->pluck('plan_name')->toArray(); // Extract plan names
            // Create a request object with required data
            $request = new Request();
            $request->merge(['userId' => $userId, 'currentPlanNames' => json_encode($currentPlanNameArr)]);
            $this->deleteUserSubscription($request);

        }

    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:cxs_user,email',
        ]);

        $user = CxsUser::select("id", "company_id", "email", "full_name")->where('email', $request->email)->first();

        // Generate OTP
        $otp = Str::random(6);  // Generate a 6-character random string
        $user->OTP = $otp;
        $user->password = Hash::make($otp);
        $user->force_reset_flag = "Y";
        $user->save();
        $link = env('UI_URL') . "auth/forgot-password/" . md5($user->id) . "/" . md5(time()) . "/";
        $userDetails = ["id" => $user->id, "OTP" => $otp, "user_email" => $user['email'], "full_name" => $user['full_name'], 'link' => $link];
        // dd($userDetails);
        // Send OTP via email
        try {
            Mail::to($userDetails['user_email'])
                ->cc('kaveri.nagunuri@coexsys.com')
                ->send(new SendOtpMail($userDetails));
            // Optionally, log success or perform other actions
            Log::info("OTP email sent successfully to " . $userDetails['user_email']);
        } catch (\Exception $e) {
            // Handle the error, log it, or notify the admin
            Log::error("Failed to send OTP email to {$user->email}: " . $e->getMessage());
            // Optionally, provide feedback to the user or take alternate actions
            return response()->json([
                'success' => false,
                'message' => 'Unable to send OTP email. Please try again later.',
            ], 500);
        }
        return response()->json([
            'message' => 'OTP sent to your email address.',
        ]);
    }
    public function upload(Request $request)
    {
        // Validate the uploaded file
        $request->validate([
            'file' => 'required|file|max:2048', // max size of 2MB, adjust as necessary
        ]);

        // Handle the file upload
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filename = time() . $file->getClientOriginalName(); // Unique filename
            $path = $request->file('file')->storeAs('', $filename, 'public');  // Store the file in the 'public/uploads' directory
            // return response()->json(['message' => 'File uploaded successfully'], 200);
            return redirect()->back()->with('success', 'File uploaded successfully at path' . $path);
        }

        // return response()->json(['message' => 'No file uploaded'], 400);
        return redirect()->back()->with('fail', 'File not uploaded successfully!');


    }

    public function getUserSubscriptionData(Request $request)
    {
        $user = CxsUser::find($request->id);
        $companyId = $user->company_id;

        // Retrieve user data and join with licensed products
        // Fetch the user with their licensed products
        $licensed_user = CxsUser::select(
            'users.*',
            'licensed_products.attendance_flag',
            'licensed_products.timekeeping_flag',
            'licensed_products.projects_flag',
            'licensed_products.issue_tracking_flag',
            'licensed_products.expense_flag',
            'licensed_products.product_name',
            'licensed_products.plan_name',
            'licensed_products.plan_code',
            'licensed_products.account_status',
            'licensed_products.status_date',
            'licensed_products.plan_price',
            'licensed_products.last_update_date AS last_plan_update_date'
        )
            ->from('cxs_user AS users')
            ->join('cxs_licensed_products AS licensed_products', 'licensed_products.user_id', '=', 'users.id')
            ->where('users.id', $user->id)
            ->where('users.company_id', $companyId)
            ->orderBy('users.full_name')
            ->first();

        $planUsageState = $this->getPlanTotalUsageState();
        $UserSubscriptionData = [
            'user' => $user,
            'planUsageState' => $planUsageState,
        ];
        if ($licensed_user) {
            $UserSubscriptionData['user'] = $licensed_user;
        }

        // Get user's current subscription plans
        $subscriptions = DB::table('cxs_licensed_products_subscription')->where('user_id', $user->id)
            ->where('company_id', $companyId)
            ->get();
        if ($subscriptions) {
            $currentPlanNameArr = $subscriptions->pluck('plan_name')->toArray(); // Extract plan names
            $UserSubscriptionData['subscriptions'] = $subscriptions;
            $UserSubscriptionData['currentPlanNameArr'] = $currentPlanNameArr;

        }
        return response()->json($UserSubscriptionData);

    }

    private function getPlanTotalUsageState()
    {
        $user = Auth::user();
        $companyId = $user->company_id;
        $plan_data_arr = [];
        // Query to get the licenses for the logged-in user and company
        $licenses = License::orderBy('next_billing_at', 'DESC')
            ->where('company_id', $companyId)
            // ->where('user_id', $user->id)
            ->get();


        // Iterate through each license and accumulate the values
        foreach ($licenses as $license) {
            $plan_data_arr[$license->plan_type] = [
                'total_licenses' => $license->total_licenses,
                'plan_name' => $license->plan_name,
                'plan_code' => $license->plan_code,
                'licenses_available' => $license->licenses_available,
                'licenses_used' => $license->licenses_used,
                'subscription_id' => $license->subscription_id,
            ];
        }
        return $plan_data_arr;
    }


    public function updateUserSubscription(Request $request)
    {
        $currentUser = Auth::user();
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        $currentTime = Carbon::now($currentTimezone);
        try {
            DB::beginTransaction();

            $userId = $request->userId;
            $newPlanNames = json_decode($request->currentPlanNames, true) ?? [];

            // Reset user's licensed products
            $this->resetUserLicenses($userId, $currentTime, $currentTimezone, $currentUser);

            // Get current plan data
            $currentPlans = $this->getCurrentPlans($userId, $currentUser);

            // Handle unsubscriptions
            $unsubscribedPlans = $this->getUnsubscribedPlans($currentPlans, $newPlanNames);
            $this->processUnsubscriptions($userId, $unsubscribedPlans);

            // Handle new subscriptions
            if (!empty($newPlanNames)) {
                $unavailablePlans = $this->validateLicenseAvailability($newPlanNames, $currentUser);

                if (!empty($unavailablePlans)) {
                    DB::rollBack();
                    return $this->errorResponse($unavailablePlans);
                }

                $this->activateUserLicenses($userId, $currentTime, $currentUser, $currentTimezone);
                $this->processNewSubscriptions($userId, $newPlanNames, $currentTime, $currentUser, $currentTimezone);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'New plan is subscribed to user'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating subscription: ' . $e->getMessage()
            ], 500);
        }
    }

    private function resetUserLicenses($userId, $currentTime, $currentTimezone, $currentUser)
    {
        DB::table('cxs_licensed_products')
            ->where('user_id', $userId)
            ->update([
                'plan_name' => '',
                'plan_code' => '',
                'account_status' => 'inactive',
                'attendance_flag' => 'N',
                'issue_tracking_flag' => 'N',
                'timekeeping_flag' => 'N',
                'projects_flag' => 'N',
                'expense_flag' => 'N',
                'invoicing_flag' => 'N',
                'last_update_date' => $currentTime,
                'updated_timezone' => $currentTimezone,
                'last_udpated_by' => $currentUser->email,
            ]);
    }

    private function getCurrentPlans($userId, $currentUser)
    {
        return DB::table('cxs_licensed_products_subscription')
            ->where('user_id', $userId)
            ->where('company_id', $currentUser->company_id)
            ->get()
            ->map(function ($row) {
                return $row->plan_name . ' ## ' . $row->plan_code;
            })
            ->toArray();
    }

    private function getUnsubscribedPlans($currentPlans, $newPlans)
    {
        return !empty($newPlans) ? array_diff($currentPlans, $newPlans) : $currentPlans;
    }

    private function processUnsubscriptions($userId, $unsubscribedPlans)
    {
        foreach ($unsubscribedPlans as $planData) {
            [$planName, $planCode] = explode(' ## ', trim($planData));

            // Remove subscription
            DB::table('cxs_licensed_products_subscription')
                ->where('user_id', $userId)
                ->where('plan_name', $planName)
                ->where('plan_code', $planCode)
                ->delete();

            // Update license counts
            $this->updateLicenseCount($planName, $planCode, 1, -1);
        }
    }

    private function validateLicenseAvailability($planNames, $currentUser)
    {
        $unavailablePlans = [];
        foreach ($planNames as $planData) {
            [$planName, $planCode] = $this->parsePlanData($planData);

            $license = DB::table('cxs_manage_licenses')
                ->where('user_id', $currentUser->id)
                ->where('plan_name', $planName)
                ->when($planCode, function ($query) use ($planCode) {
                    return $query->where('plan_code', $planCode);
                })
                ->first();

            if ($license && $license->licenses_available == 0) {
                $unavailablePlans[] = $planName;
            }
        }
        return $unavailablePlans;
    }

    private function activateUserLicenses($userId, $currentTime, $currentUser, $currentTimezone)
    {
        DB::table('cxs_licensed_products')
            ->where('user_id', $userId)
            ->update([
                'account_status' => 'active',
                'status_date' => $currentTime,
                'projects_flag' => 'Y',
                'company_id' => $currentUser->company_id,
                'last_udpated_by' => $currentUser->email,
                'last_update_date' => $currentTime,
                'updated_timezone' => $currentTimezone,
            ]);
    }

    private function processNewSubscriptions($userId, $newPlans, $currentTime, $currentUser, $currentTimezone)
    {
        foreach ($newPlans as $planData) {
            [$planName, $planCode] = $this->parsePlanData($planData);

            $subscriptionData = [
                'user_id' => $userId,
                'plan_name' => $planName,
                'plan_code' => $planCode,
                'company_id' => $currentUser->company_id,
                'last_udpated_by' => $currentUser->email,
                'last_update_date' => $currentTime,
                'updated_timezone' => $currentTimezone,
            ];

            $this->upsertSubscription($userId, $planName, $planCode, $subscriptionData, $currentUser, $currentTime, $currentTimezone);
            $this->updateLicenseCount($planName, $planCode, -1, 1, $currentUser, $currentTime, $currentTimezone);
            $this->handleLicenseRequest($userId, 'projects_flag');
        }
    }

    private function parsePlanData($planData)
    {
        return strpos($planData, ' ## ') !== false
            ? explode(" ## ", $planData)
            : [$planData, null];
    }

    private function updateLicenseCount($planName, $planCode, $availableDelta, $usedDelta, $currentUser, $currentTime, $currentTimezone)
    {
        DB::table('cxs_manage_licenses')
            // ->where('user_id', $currentUser->id)
            ->where('plan_name', $planName)
            ->when($planCode, function ($query) use ($planCode) {
                return $query->where('plan_code', $planCode);
            })
            ->update([
                'licenses_available' => DB::raw("licenses_available + $availableDelta"),
                'licenses_used' => DB::raw("licenses_used + $usedDelta"),
                'last_udpated_by' => $currentUser->email,
                'last_update_date' => $currentTime,
                'updated_timezone' => $currentTimezone,
            ]);
    }

    private function upsertSubscription($userId, $planName, $planCode, $data, $currentUser, $currentTime, $currentTimezone)
    {
        $subscription = DB::table('cxs_licensed_products_subscription')
            ->where('user_id', $userId)
            ->where('plan_name', $planName)
            ->where('plan_code', $planCode)
            ->first();

        if ($subscription) {
            DB::table('cxs_licensed_products_subscription')
                ->where('user_id', $userId)
                ->where('plan_name', $planName)
                ->where('plan_code', $planCode)
                ->update($data);
        } else {
            $data['creation_date'] = $currentTime;
            $data['created_timezone'] = $currentTimezone;
            $data['created_by'] = $currentUser->email;
        //     DB::table('cxs_licensed_products_subscription')->insert($data);
        //     $licensedProduct = DB::table('cxs_licensed_products')->where('user_id', $userId)->first();
        //     if(!$licensedProduct) {
        //         $licensedProduct = DB::table('cxs_licensed_products')->where('user_id', Auth::user()->id)->first();
        //         $licensedProductArray = (array) $licensedProduct;
        //         unset($licensedProductArray['user_id']); // This is crucial to avoid duplicate key error
    
        //         // Insert new record
        //         $licensedProductArray['user_id'] = $userId;
        //         // $licensedProductArray['plan_name'] = $planName;
        //         // $licensedProductArray['plan_code'] = $planCode;
        //         // $licensedProductArray['plan_code'] = $planCode;

        //         $licensedProductArray['created_by'] = $currentUser->email;
        //         $licensedProductArray['creation_date'] = $currentTime;
        //         $licensedProductArray['created_timezone'] = $currentTimezone;
        //         $licensedProductArray['last_udpated_by'] = $currentUser->email; // Note: your DB has a typo "udpated"
        //         $licensedProductArray['last_update_date'] = $currentTime;
        //         $licensedProductArray['updated_timezone'] = $currentTimezone;
            
        //         DB::table('cxs_licensed_products')->insert($licensedProductArray);

        //     }

        }
    }

    private function handleLicenseRequest($userId, $application)
    {
        $pendingRequest = DB::table('cxs_license_requests')
            ->where('requestor_user_id', $userId)
            ->where('status', 'SENT')
            ->where('application_requested', $application)
            ->exists();

        if ($pendingRequest) {
            DB::table('cxs_license_requests')
                ->where('requestor_user_id', $userId)
                ->where('status', 'SENT')
                ->where('application_requested', $application)
                ->update(['status' => 'APPROVED']);
        }
    }

    private function errorResponse($unavailablePlans)
    {
        $planList = implode(", ", $unavailablePlans);
        $verb = count($unavailablePlans) > 1 ? "are" : "is";
        return response()->json([
            'success' => false,
            'message' => "Error! '{$planList}' {$verb} not available. Please purchase new license to assign it to user."
        ]);
    }

    public function deleteUserSubscription(Request $request)
    {
        try {
            $user_id = $request->userId;
            $user = CxsUser::find($user_id);
            $companyId = $user->company_id;
            $check_user_plan_data = json_decode($request->currentPlanNames, true);

            // Get current user info
            $currentUser = Auth::user();
            $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
            date_default_timezone_set($currentTimezone);  // Set PHP's default timezone

            $currTz = date_default_timezone_get();
            // $currTz = $currentUser->user_timezone;
            $curTime = Carbon::now($currTz);

            // Get current plan data
            $current_plan_data_arr = DB::table('cxs_licensed_products_subscription')
                ->where('user_id', $user_id)
                ->where('company_id', $companyId)
                ->get()
                ->map(function ($row) {
                    return $row->plan_name . ' ## ' . $row->plan_code;
                })->toArray();

            // Determine plans to be removed
            // $plans_to_remove = count($check_user_plan_data) > 0
            //     ? array_diff($current_plan_data_arr, $check_user_plan_data)
            //     : $current_plan_data_arr;
            //     dd($plans_to_remove);

            // Process license deletions
            if (count($current_plan_data_arr) > 0) {
                DB::beginTransaction();
                try {
                    foreach ($current_plan_data_arr as $plan_data) {
                        [$plan_name, $plan_code] = explode(' ## ', trim($plan_data));

                        // Delete from licensed products subscription
                        DB::table('cxs_licensed_products_subscription')
                            ->where('user_id', $user_id)
                            ->where('plan_name', $plan_name)
                            ->where('plan_code', $plan_code)
                            ->delete();
                        // DB::table('cxs_licensed_products')
                        //     ->where('user_id', $user_id)
                        //     ->delete();

                        // Update license count in manage licenses
                        $license = DB::table('cxs_manage_licenses')
                            // ->where('user_id', $currentUser->id)
                            ->where('plan_name', $plan_name)
                            ->where('plan_code', $plan_code)
                            ->first();

                        if ($license) {
                            DB::table('cxs_manage_licenses')
                                // ->where('user_id', $currentUser->id)
                                ->where('plan_name', $plan_name)
                                ->where('plan_code', $plan_code)
                                ->update([
                                    'licenses_available' => DB::raw('licenses_available + 1'),
                                    'licenses_used' => DB::raw('licenses_used - 1'),
                                    'last_update_date' => $curTime,
                                    'updated_timezone' => $currTz,
                                    'last_udpated_by' => $currentUser->email
                                ]);
                        }

                        // Update user's licensed products flags
                        DB::table('cxs_licensed_products')
                            ->where('user_id', $user_id)
                            ->update([
                                'plan_name' => '',
                                'plan_code' => '',
                                'projects_flag' => 'N',
                                'last_update_date' => $curTime,
                                'updated_timezone' => $currTz,
                                'last_udpated_by' => $currentUser->email
                            ]);
                    }

                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'message' => 'License successfully removed from user'
                    ]);

                } catch (\Exception $e) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Error removing license: ' . $e->getMessage()
                    ], 500);
                }
            }

            // If no plans were removed but the request completed
            return response()->json([
                'success' => true,
                'message' => 'No licenses were removed'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error processing request: ' . $e->getMessage()
            ], 500);
        }
    }


    function updateLicenseRequestStatus($req_user_id, $status, $application)
    {
        $succ = 0;
        $msg = "";

        // Determine the action based on the status
        $action = ($status == "APPROVED") ? "approve" : "reject";

        // Get the current timezone and current time
        $currTz = session('login_user_array.user_timezone', 'UTC');
        $curTime = Carbon::now(new DateTimeZone($currTz))->format('Y-m-d H:i:s');

        /********************Update Status in License Request Table********************/
        $updateData = [
            'status' => $status,
            'last_update_date' => $curTime,
            'updated_timezone' => $currTz,
            'last_udpated_by' => Auth::user()->email
        ];

        /********************Update Status in License Request Table********************/

        DB::table('cxs_license_requests')->where('requestor_user_id', $req_user_id)
            ->where('application_requested', $application)
            ->update($updateData);

        $user = CxsUser::select('full_name', 'user_email')->where('id', $req_user_id)->first();

        /*******************Send Email Notification to User*******************/
        Mail::to($user->email)->send(new LicenseRequestMail($user->full_name, $action));

    }

    public function closeAccountRequest(Request $request)
    {
        $success = 0;
        $message = "";

        // Retrieve current user's information
        $user = Auth::user(); // Assuming Laravel Auth is used
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone
        // $currentTz = $user->user_timezone ?? config('app.timezone'); // Fallback to app default timezone
        // $currentDateTime = now()->setTimezone($currentTz); // Current date-time with user timezone

        $curTime = Carbon::now($currentTimezone);
        $currTz = date_default_timezone_get();

        // Check if the company has already requested closure
        $company = Company::where('id', $user->company_id)->first();

        if ($company && $company->is_close_request === 'Y') {
            $message = "Company Account Close Request already sent.";
        } else {
            // Update company record with closure request details
            $company->update([
                'is_close_request' => 'Y',
                'close_request_by_user_id' => $user->id,
                'close_request_datetime' => $curTime,
                'last_update_date' => $curTime,
                'updated_timezone' => $currTz,
                'last_updated_by' => $user->email ?? '',
            ]);

            $success = 1;
            $message = "ATTENTION: Your account closure request has been received. A Coexsys representative will be in touch soon.";
        }

        // Return response as JSON
        return response()->json([
            'success' => $success === 1,
            'message' => $message,
        ]);
    }
}


// function updateUserSubscription(Request $request)
// {
//     $user_id = $request->userId;
//     $check_user_plan_data = json_decode($request->currentPlanNames, true);
//     $succ = 0;
//     $msg = "";

//     // Get current user info
//     $currentUser = Auth::user();
//     $currTz = $currentUser->user_timezone;
//     $curTime = Carbon::now($currTz);

//     $is_all_plan_available = true;
//     $unavailable_plan_arr = [];

//     // Set flags to N before update
//     DB::table('cxs_licensed_products')->where('user_id', $user_id)
//         ->update([
//             'plan_name' => '',
//             'plan_code' => '',
//             'account_status' => 'inactive',
//             'attendance_flag' => 'N',
//             'issue_tracking_flag' => 'N',
//             'timekeeping_flag' => 'N',
//             'projects_flag' => 'N',
//             'expense_flag' => 'N',
//             'invoicing_flag' => 'N',
//             'last_update_date' => $curTime,
//             'updated_timezone' => $currTz,
//             'last_udpated_by' => $currentUser->email,
//         ]);

//     // Get current plan data
//     $current_plan_data_arr = DB::table('cxs_licensed_products_subscription')->where('user_id', $user_id)
//         ->where('company_id', $currentUser->company_id)
//         ->get()
//         ->map(function ($row) {
//             return $row->plan_name . ' ## ' . $row->plan_code;
//         })->toArray();
//         dd($current_plan_data_arr);

//     // Determine unsubscribed plans
//     $unsubscribe_plan_data_arr = count($check_user_plan_data) > 0
//         ? array_diff($current_plan_data_arr, $check_user_plan_data)
//         : $current_plan_data_arr;

//     // Delete entries in License Product Subscription
//     if (count($unsubscribe_plan_data_arr) > 0) {

//         foreach ($unsubscribe_plan_data_arr as $plan_data) {
//             [$plan_name, $plan_code] = explode(' ## ', trim($plan_data));

//             DB::table('cxs_licensed_products_subscription')
//                 ->where('user_id', $user_id)
//                 ->where('plan_name', $plan_name)
//                 ->where('plan_code', $plan_code)
//                 ->delete();

//             // Update license quantity in cxs_manage_licenses
//             $manageLicense = DB::table('cxs_manage_licenses')
//                 ->where('user_id', $currentUser->id)
//                 ->where('plan_name', $plan_name)
//                 ->where('plan_code', $plan_code)
//                 ->first();

//             if ($manageLicense) {
//                 $manageLicense->licenses_available = $manageLicense->licenses_available + 1;
//                 $manageLicense->licenses_used =  $manageLicense->licenses_used  - 1;
//                 $manageLicense->last_update_date = $curTime;
//                 $manageLicense->updated_timezone = $currTz;
//                 $manageLicense->last_udpated_by = $currentUser->email;
//                 $manageLicense->save();
//             }
//         }

//     }

//     if (count($check_user_plan_data) > 0) {
//         // Check if licenses are available for the new plans
//         foreach ($check_user_plan_data as $plan_data) {
//             // Validate and split the plan data
//             if (strpos($plan_data, ' ## ') !== false) {
//                 [$plan_name, $plan_code] = explode(" ## ", $plan_data);
//             } else {
//                 $plan_name = $plan_data;
//                 $plan_code = null; // or assign a default value if required
//             }
//             $manageLicense = License::where('user_id', $currentUser->id)
//                 ->where('plan_name', $plan_name)
//                 ->when($plan_code, function ($query) use ($plan_code) {
//                     return $query->where('plan_code', $plan_code);
//                 })
//                 ->first();
//             if ($manageLicense && $manageLicense->licenses_available == 0) {
//                 $is_all_plan_available = false;
//                 $unavailable_plan_arr[] = $plan_name;
//             }
//         }

//         if ($is_all_plan_available) {
//             // Update licensed products and set relevant flags
//             $insArr = [
//                 'account_status' => 'active',
//                 'status_date' => $curTime,
//                 'projects_flag' => 'Y'
//             ];

//             DB::table('cxs_licensed_products')
//                 ->where('user_id', $user_id)
//                 ->update(array_merge($insArr, [
//                     'company_id' => $currentUser->company_id,
//                     'last_udpated_by' => $currentUser->email,
//                     'last_update_date' => $curTime,
//                     'updated_timezone' => $currTz,
//                 ]));

//             // Fetch the license data
//             $license = License::where('user_id', Auth::user()->id)
//                 ->where('plan_name', $plan_name)
//                 ->where('plan_code', $plan_code)
//                 ->first();

//             if ($license) {
//                 $existing_total_licenses = $license->total_licenses;
//                 $existing_licenses_available = $license->licenses_available;
//                 $existing_licenses_used = $license->licenses_used;

//                 // Update license count
//                 $new_licenses_available = $existing_licenses_available - 1;
//                 $new_licenses_used = $existing_licenses_used + 1;

//                 // Update the license record
//                 License::where('user_id', Auth::user()->id)->update([
//                     'licenses_available' => $new_licenses_available,
//                     'licenses_used' => $new_licenses_used,
//                     'last_update_date' => $curTime,
//                     'updated_timezone' => $currTz,
//                     'last_udpated_by' => Auth::user()->email,
//                 ]);
//             }
//             foreach ($check_user_plan_data as $plan_data) {
//                   // Validate and split the plan data
//             if (strpos($plan_data, ' ## ') !== false) {
//                 [$plan_name, $plan_code] = explode(" ## ", $plan_data);
//             } else {
//                 $plan_name = $plan_data;
//                 $plan_code = null; // or assign a default value if required
//             }

//                 $subscriptionData = [
//                     'user_id' => $user_id,
//                     'plan_name' => $plan_name,
//                     'plan_code' => $plan_code,
//                     'company_id' => $currentUser->company_id,
//                     'last_udpated_by' => $currentUser->email,
//                     'last_update_date' => $curTime,
//                     'updated_timezone' => $currTz,
//                 ];
//                 // Check if record exists
//                 $subscription = DB::table('cxs_licensed_products_subscription')->where('user_id', $user_id)
//                     ->where('plan_name', $plan_name)
//                     ->where('plan_code', $plan_code)
//                     ->first();
//                 if ($subscription) {
//                     // Update existing record
//                     DB::table('cxs_licensed_products_subscription')->where('user_id', $user_id)
//                         ->where('plan_name', $plan_name)
//                         ->where('plan_code', $plan_code)
//                         ->update($subscriptionData);
//                 } else {
//                     $subscriptionData['creation_date'] = $curTime;
//                     $subscriptionData['created_timezone'] = $currTz;
//                     $subscriptionData['created_by'] = $currentUser->email;

//                     $newSubscription = DB::table('cxs_licensed_products_subscription')->insert($subscriptionData);
//                     // Check if User made request for this plan
//                     $application = 'projects_flag';
//                     if (
//                         DB::table('cxs_license_requests')->where('requestor_user_id', $user_id)
//                             ->where('status', 'SENT')
//                             ->exists()
//                     ) {
//                         if (
//                             DB::table('cxs_license_requests')->where('requestor_user_id', $user_id)
//                                 ->where('status', 'SENT')
//                                 ->where('application_requested', $application)
//                                 ->exists()
//                         ) {
//                             // Update the license request status
//                             $this->updateLicenseRequestStatus($user_id, 'APPROVED', $application);
//                         }
//                     }
//                 }
//             }
//         }
//     }

//     if (!$is_all_plan_available) {
//         $msg = implode(", ", $unavailable_plan_arr);
//         $a = count($unavailable_plan_arr) > 1 ? "are" : "is";
//         $msg = "Error! '" . $msg . "' $a not available. Please purchase new license to assign it to user.";
//     } else {
//         $succ = 1;
//         $msg = "New plan is subscribed to user ";
//     }

//     // return ['succ' => $succ, 'msg' => $msg];
//     return response()->json(['success' => true, 'message' => $msg]);

// }
