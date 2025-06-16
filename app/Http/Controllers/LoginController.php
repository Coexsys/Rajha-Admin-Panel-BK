<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CxsUser;
use App\Models\Company;
use App\Models\Project;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Services\ZohoService;
use App\Mail\ForgotPassword;
use Illuminate\Support\Facades\Mail;  // Import the Mail facade
use Illuminate\Support\Str;
use Carbon\Carbon;
use DateTime;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use App\Traits\GlobalVariablesTrait;
use App\Mail\SendConfirmationMail;
use App\Mail\LoginOtpMail;
use Log;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Cache;



class LoginController extends Controller
{
    protected $zohoService;
    protected $client;
    use GlobalVariablesTrait;

    public function __construct(ZohoService $zohoService)
    {
        $this->zohoService = $zohoService;
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:cxs_user,email',
        ], [
            'email.required' => 'The email address is required.',
            'email.email' => 'Please provide a valid email address.',
            'email.exists' => 'This Email Address is not registered.',
        ]);

        $user = CxsUser::select("id", "company_id", "email", "full_name")->where('email', $request->email)->first();
        $user->OTP = "";
        $user->save();
        // Generate link
        $link = env('UI_URL') . "auth/forgot-password/" . md5($user->id) . "/" . md5(time()) . "/";
        // Send Link via email
        Mail::to($user->email) // Tech support email
            ->cc('kaveri.nagunuri@coexsys.com')  // CC the user
            ->send(new ForgotPassword($user->full_name, $link));

        return response()->json([
            'message' => 'OTP sent to your email address.',
        ]);
    }


    public function login(Request $request): JsonResponse
    {
        $email = $request->input('email');
        $password = $request->input('password');
        $keepSignIn = $request->input('rememberMe', '');

        if ($email === null || trim($email) === '') {
            return response()->json([
                'name' => 'Bad Request',
                'target' => 'email',
                'message' => 'Email is required'
            ], 400);
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return response()->json([
                'name' => 'Bad Request',
                'target' => 'email',
                'message' => 'Invalid email'
            ], 400);
        }

        if ($password === null || trim($password) === '') {
            return response()->json([
                'name' => 'Bad Request',
                'target' => 'password',
                'message' => 'Password is required'
            ], 400);
        }

        $user = CxsUser::where('email', $email)->first();
        if ($user === null) {
            return response()->json([
                'name' => 'Bad Request',
                'target' => 'email',
                'message' => 'Email does not exist'
            ], 400);
        }
        // Check user status
        // if ($user->user_status !== 'Active') {
        //     return response()->json([
        //         'name' => 'Bad Request',
        //         'target' => 'email',
        //         'message' => 'Account is not active. Please contact administrator.'
        //     ], 400);
        // }
        if (!Hash::check($password, $user->password)) {
            return response()->json([
                'name' => 'Bad Request',
                'target' => 'password',
                'message' => 'Password is incorrect'
            ], 400);
        }
        // Generate OTP
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Store OTP in cache with 5 minutes expiry
        Cache::put('login_otp_' . $email, $otp, 300);
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone
        $date = new DateTime('now', new DateTimeZone($currentTimezone));
        $date = Carbon::now($currentTimezone);
        $currentTz = date_default_timezone_get();
        $user->last_update_date = $date;
        $user->updated_timezone = $currentTz;
        $user->last_updated_by = $user->email;
        $user->OTP = $otp;
        $user->save();
        $userDetails = ["OTP" => $otp, "user_email" => $email];
        try {
            Mail::to($userDetails['user_email'])
                ->cc('kaveri.nagunuri@coexsys.com')->send(new LoginOtpMail($userDetails));
            // Optionally, log success or perform other actions
            Log::info("OTP email sent successfully to " . $userDetails['user_email']);
        } catch (\Exception $e) {
            // Handle the error, log it, or notify the admin
            Log::error("Failed to send OTP email to {$email}: " . $e->getMessage());
            // Optionally, provide feedback to the user or take alternate actions
            return response()->json([
                'success' => false,
                'message' => 'Unable to send OTP email. Please try again later.',
            ], 500);
        }
        return response()->json([
            'message' => 'OTP sent successfully',
        ], 200);
    }
    public function verifyLoginOTP(Request $request): JsonResponse
    {
        $email = $request->input('email');
        $password = $request->input('password');
        $otp = $request->input('otp');
        $keepSignIn = $request->input('rememberMe', '');

        $user = CxsUser::where('email', $email)->first();
        // dd($user);

        // Validate OTP
        // $cachedOTP = Cache::get('login_otp_' . $email);

        if ($user === null || $user->OTP !== $otp) {
            return response()->json([
                'name' => 'Bad Request',
                'target' => 'otp',
                'message' => 'Invalid or expired OTP'
            ], 400);
        }

        // Clear used OTP
        Cache::forget('login_otp_' . $email);
        $user->OTP = "";
        $user->save();


        if ($user === null) {
            return response()->json([
                'name' => 'Bad Request',
                'target' => 'email',
                'message' => 'Email does not exist'
            ], 400);
        }
        if (!Hash::check($password, $user->password)) {
            return response()->json([
                'name' => 'Bad Request',
                'target' => 'password',
                'message' => 'Password is incorrect'
            ], 400);
        }
        $companyDetails = Company::where('id', $user->company_id)->first()->toArray();

        try {
            if ($user->user_role === 'Admin') {
                $this->checkAdminSubscription($user);
            } else {
                // Check Manage License for regular users
                $this->checkUserLicense($user);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Please contact administrator.',
                'error' => $e->getMessage(),
            ], 500);
        }
        if (is_array($companyDetails) && isset($companyDetails['company_logo'])) {
            $user["company_logo"] = $companyDetails['company_logo'] !== "" ? $companyDetails['company_logo'] : null;
        } else {
            $user["company_logo"] = null;
        }

        $token = JWTAuth::attempt([
            'full_name' => $user->full_name,
            'email' => $email,
            'password' => $password,
        ]);
        if ($token === false || $token === null) {
            return response()->json([
                'name' => 'Bad Request',
                'message' => 'Invalid Credentials'
            ], 400);
        }

        // $project_ids = Project::where('project_owner', $user->id)->where('company_id', $user->company_id)->pluck('project_id')->toArray();
        // $tasks = DB::table('cxs_projects_tasks')->whereRaw("FIND_IN_SET(?, resources)", [$user->id])->get();

        // foreach ($tasks as $task) {
        //     if (!in_array($task->project_id, $project_ids)) {
        //         array_push($project_ids, $task->project_id);
        //     }
        // }

        $projects = Project::where('company_id', $user->company_id)->get();
        $owners = $this->getOwners($user);
        $company_logo = ($companyDetails['company_logo'] != "") ? $companyDetails['company_logo'] : null;

        return response()->json([
            'token' => $token,
            'user' => $user,
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'company_logo' => $company_logo,
            'projects' => $projects,
            'owners' => $owners
        ], 200);
    }

    public function resendOTP(Request $request): JsonResponse
    {
        $email = $request->input('email');

        $user = CxsUser::where('email', $email)->first();

        // Generate new OTP
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Store OTP in cache with 5 minutes expiry
        Cache::put('login_otp_' . $email, $otp, 300);
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone
        $date = new DateTime('now', new DateTimeZone($currentTimezone));
        $date = Carbon::now($currentTimezone);
        $currentTz = date_default_timezone_get();
        $user->last_update_date = $date;
        $user->updated_timezone = $currentTz;
        $user->last_updated_by = $user->email;
        $user->OTP = $otp;
        $user->save();
        $userDetails = ["OTP" => $otp, "user_email" => $email];
        try {
            Mail::to($userDetails['user_email'])
                ->cc('kaveri.nagunuri@coexsys.com')->send(new LoginOtpMail($userDetails));
            // Optionally, log success or perform other actions
            Log::info("OTP email sent successfully to " . $userDetails['user_email']);
        } catch (\Exception $e) {
            // Handle the error, log it, or notify the admin
            Log::error("Failed to send OTP email to {$email}: " . $e->getMessage());
            // Optionally, provide feedback to the user or take alternate actions
            return response()->json([
                'success' => false,
                'message' => 'Unable to send OTP email. Please try again later.',
            ], 500);
        }
        return response()->json([
            'message' => 'OTP sent successfully',
        ], 200);
    }

    private function checkAdminSubscription($user)
    {
        try {
            $subscriptionDetails = DB::table('cxs_licensed_products')->where('user_id', $user->id)->first();
            if (!$subscriptionDetails) {
                throw new \Exception('No subscription assigned. Please contact the site administrator.');
            }
            $subscriptionId = $subscriptionDetails->subscription_id;
            $zohoService = new ZohoService();
            $accessToken = $zohoService->refreshAccessToken();

            $subscription = $zohoService->getSelectedSubscriptions($accessToken, "subscriptions/{$subscriptionId}");
            $resultArray = json_decode(json_encode($subscription), true); // Convert to array
            if (isset($resultArray["code"]) && $resultArray["code"] == "0") {
                if (!isset($subscription['subscription']['status'])) {
                    throw new \Exception("Subscription status is not available. Please try again later.", 400);
                }
                $subscription = $subscription['subscription'];

            } else {
                $responseData = json_decode($resultArray['original']['response'], true);

                // Extract the "message"
                $invalidCardMessage = $responseData['message'] ?? 'Message not found';
                throw new \Exception($invalidCardMessage, 400);
            }
            
            // if ( $subscription['status'] === 'trial' && $subscription['trial_remaining_days'] === 1 && !isset($subscription['card'])) {
            //     throw new \Exception("You have 1 day remaining in your trial. Please add a credit card to continue using the service.", 403);

            // }
    
            // if (isset($subscription['trial_remaining_days']) && $subscription['trial_remaining_days'] == 0) {
            //     if (isset($subscription['status']) && in_array($subscription['status'], ['trial_expired', 'expired', 'trial']) && !isset($subscription['card'])) {
            //         $user->user_status = "Inactive";
            //         $user->save();
            //         throw new \Exception("Your 14 days trial has expired.", 403);
            //     }
                
                
            //     // if (!isset($subscription['card'])) {
            //     //     $user->user_status = "Inactive";
            //     //     $user->save();
            //     //     throw new \Exception("Your 14 days trial has expired.", 403);

            //     // }
            // }

            // if ($user->user_type == "Try") {
            $status = $subscription['status'];
            switch ($status) {
                case 'live':
                    if ($user->user_status == "Inactive") {
                        $user->user_status = "Active";
                        $user->save();
                    }

                    $user['is_trial'] = false;
                    if (!isset($subscription['card'])) {
                        $user['hasCard'] = false;
                        throw new \Exception("Valid credit card information is required.", 403);
                    }else {
                        $user['hasCard'] = true;
                    }
                    $this->postUpdatesOnUpgradeSubscription($subscription, $user);
                    break;

                case 'trial':
                    $user['is_trial'] = true;
                    if(!isset($subscription['card'])){
                        $user['hasCard'] = false;
                    }else {
                        $user['hasCard'] = true;
                    }
                    if ( $subscription['trial_remaining_days'] === 1 && !isset($subscription['card'])) {
                        throw new \Exception("You have 1 day remaining in your trial.", 403);
                    }else if ( $subscription['trial_remaining_days'] === 0 && !isset($subscription['card'])) {
                        throw new \Exception("This subscription cannot be updated as it is scheduled to renew today.", 403);
                    }else {
                        $user['trial_remaining_days'] = $subscription['trial_remaining_days'] ?? 0;
                    }
                    break;

                case 'trial_expired':
                case 'expired':
                    $user->user_status = "Inactive";
                    $user->save();
                    $user['is_trial'] = true;
                    $user['trial_remaining_days'] = 0;
                    throw new \Exception("Your Subscription had been Trial Expired.", 403);
                case 'cancelled':
                    $user->user_status = "Inactive";
                    $user->save();
                    $user['is_trial'] = true;
                    $user['trial_remaining_days'] = 0;
                    throw new \Exception("Your Subscription has been cancelled due to past due payments.  Please email to support@coexsys.com to reactivate your subscription", 403);

                default:
                    throw new \Exception("Invalid subscription status: {$status}", 400);
            }
            if ($user->user_type == "Buy") {
                $user['is_trial'] = false;
                $license = DB::table('cxs_manage_licenses')->where('subscription_id', $subscription['subscription_id'])->first();
                if ($license && $license->total_licenses == 0) {
                    $this->postUpdatesOnUpgradeSubscription($subscription, $user);
                }
            }

        } catch (\Exception $e) {
            throw new \Exception($e->getMessage(), $e->getCode() ?: 500);
        }

    }

    private function checkUserLicense($user)
    {
        $license = DB::table('cxs_licensed_products_subscription')->where('user_id', $user->id)->first();
        if (!$license) {
            throw new \Exception('No license assigned. Please contact the site administrator.');
        }
    }

    public function getOwners($user)
    {
        $company_id = $user->company_id;
        $owners = DB::table('cxs_user as cu')
            ->select([
                'cu.id',
                'cu.full_name as name',
                'cu.email'
            ])
            ->where('cu.user_status', 'Active')
            ->where('cu.company_id', $company_id)
            ->where(function ($query) use ($user) {  // Added use ($user) here
                $query->whereExists(function ($subquery) {
                    $subquery->select(DB::raw(1))
                        ->from('cxs_licensed_products as cp')
                        ->whereColumn('cp.user_id', 'cu.id');
                })
                    ->orWhereExists(function ($subquery) {  // Already had use ($user) here
                    $subquery->select(DB::raw(1))
                        ->from('cxs_licensed_products_subscription as cps')
                        ->whereColumn('cps.user_id', 'cu.id');
                });
            })
            ->orderBy('cu.full_name')
            ->get();
        return $owners;
    }
    public function checkAuth(Request $request): JsonResponse
    {
        // $token = $request->header('Authorization');

        // if ($token === null || trim($token) === '') {
        //     return response()->json([
        //         'authenticated' => false,
        //     ], 200);
        // }
        $token = $request->header('Authorization');

        if ($token === null || trim($token) === '' || !str_starts_with($token, 'Bearer ')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 200);
        }

        $token = substr($token, 7);

        // try {
        //     $payload = JWTAuth::setToken($token)->getPayload();
        //     //  $user = JWTAuth::parseToken()->authenticate();
        //     // $payload = JWTAuth::getPayload();
        // } catch (\Exception $e) {
        //     return response()->json([
        //         'authenticated' => false,
        //     ], 400);
        // }
        try {
            $payload = JWTAuth::setToken($token)->getPayload();
        } catch (\Exception $e) {
            Log::error('Invalid Token: ', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Token is invalid'], 400);
        } catch (\Exception $e) {
            Log::error('Expired Token: ', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Token has expired'], 401);
        } catch (\Exception $e) {
            Log::error('JWT Error: ', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Token error'], 500);
        }

        $userid = $payload->get('sub');

        $user = CxsUser::query()->where('id', $userid)->first();
        $companyDetails = Company::where('id', $user->company_id)->first()->toArray();
        if (is_array($companyDetails) && isset($companyDetails['company_logo'])) {
            $user["company_logo"] = $companyDetails['company_logo'] !== "" ? $companyDetails['company_logo'] : null;
        } else {
            $user["company_logo"] = null;
        }
        try {
            if ($user->user_role === 'Admin') {
                $this->checkAdminSubscription($user);
            } else {
                // Check Manage License for regular users
                $this->checkUserLicense($user);
            }

        } catch (\Exception $e) {
            // Return error response if something goes wrong
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while fetching subscription details.',
                'error' => $e->getMessage(),
            ], 500);
        }

        if ($user === null) {
            return response()->json([
                'authenticated' => false,
            ], 400);
        }

        // $project_ids = Project::where('project_owner', $user->id)->where('company_id', $user->company_id)->pluck('project_id')->toArray();

        // $tasks = DB::table('cxs_projects_tasks')->whereRaw("FIND_IN_SET(?, resources)", [$user->id])->get();

        // foreach ($tasks as $task) {
        //     if (!in_array($task->project_id, $project_ids)) {
        //         array_push($project_ids, $task->project_id);
        //     }
        // }

        $projects = Project::where('company_id', $user->company_id)->get();

        $owners = $this->getOwners($user);

        return response()->json([
            'authenticated' => true,
            'user' => $user,
            'projects' => $projects,
            'owners' => $owners
        ], 200);
    }

    public function postUpdatesOnUpgradeSubscription($subscriptionDetails, $user)
    {
        $userId = $user->id;
        $companyId = $user->company_id;
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone
        $curTime = Carbon::now($currentTimezone);
        $currTz = date_default_timezone_get();
        $companyName = DB::table('cxs_company')
            ->where('id', $companyId)
            ->value('company_name');
        $license = DB::table('cxs_manage_licenses')->where('subscription_id', $subscriptionDetails['subscription_id'])->first();
        if (!$license) {
            $totalLicenses = $subscriptionDetails["plan"]["quantity"];
            $licenseData = [
                'user_id' => $userId,
                'company_name' => $companyName,
                'plan_name' => $subscriptionDetails["plan"]["name"],
                'plan_code' => $subscriptionDetails["plan"]["plan_code"],
                'plan_type' => $subscriptionDetails["interval_unit"],
                'subscription_id' => $subscriptionDetails["subscription_id"],
                'subscription_number' => $subscriptionDetails["subscription_number"],
                'pgw_confirmation' => "",
                'creditnote_id' => "",
                'last_billing_at' => empty($last_billing_at) ? null : $last_billing_at,
                'next_billing_at' =>  empty($subscriptionDetails["next_billing_at"]) ? null : $subscriptionDetails["next_billing_at"],
                'invoice_type' => "invoice",
                'trx_number' => isset($subscriptionDetails["child_invoice_id"]) ? $subscriptionDetails["child_invoice_id"] : "",
                'total_licenses' => $subscriptionDetails["plan"]["quantity"],
                'licenses_available' => $totalLicenses - 1,
                'licenses_used' => 1,
                'action_type' => 'upgrade',
                'company_id' => $companyId,
                'creation_date' => $curTime,
                'created_by' => $user->email,
                'created_timezone' => $currTz,
                'last_update_date' => $curTime,
                'updated_timezone' => $currTz,
                'last_udpated_by' => $user->email,
            ];
            // Insert new subscription details into `cxs_manage_license`
            DB::table('cxs_manage_licenses')->insert($licenseData);
            // Update user details if needed
            $user = CxsUser::where('id', $userId)->first();
            if ($user) {
                $user->update([
                    'user_type' => "Buy",
                    'is_try_buy' => 'Buy',
                    'last_updated_by' => $user->email,
                    'last_update_date' => $curTime,
                    'updated_timezone' => $currTz,
                ]);
            }
        }
        $licensedProduct = DB::table('cxs_licensed_products')->where('subscription_id', $subscriptionDetails['subscription_id'])->first();
        if ($licensedProduct) {
            if (isset($subscriptionDetails["card"])) {
                // Update the existing record
                DB::table('cxs_licensed_products')->where('subscription_id', $subscriptionDetails['subscription_id'])->update(["card_id" => $subscriptionDetails["card"]["card_id"]]);
            }

        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription synced successfully.',
        ]);
    }

    /**
     * Check if user needs OTP verification
     */
    public function checkUserStatus($id)
    {
        try {
            $passwordReset = CxsUser::whereRaw('md5(id) = ?', $id)
                ->first();

            // Check if OTP exists and is not verified
            $hasOtp = !empty($passwordReset->OTP);
            return response()->json([
                'requiresOtp' => $hasOtp,
                'message' => $hasOtp ? 'OTP verification required' : 'Proceed to reset password'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error checking user status',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    /**
     * Verify OTP
     */
    public function verifyOtp(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required',
                'otp' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            $passwordReset = CxsUser::whereRaw('md5(id) = ?', $request->id)
                ->where('OTP', $request->otp)
                // ->where('otp_expires_at', '>=', Carbon::now())
                ->first();

            if (!$passwordReset) {
                return response()->json([
                    'message' => 'Invalid or expired OTP',
                    'verified' => false
                ], 400);
            }

            $passwordReset->update([
                'OTP' => ""
            ]);

            return response()->json([
                'message' => 'OTP verified successfully',
                'verified' => true
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error verifying OTP',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'id' => 'required',
            'password' => 'required|string',
        ]);
        $user = CxsUser::whereRaw('md5(id) = ?', [$request->id])->first();
        if ($user) {
            $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
            date_default_timezone_set($currentTimezone);  // Set PHP's default timezone

            // Using DateTime
            $date = new DateTime('now', new DateTimeZone($currentTimezone));
            $date = Carbon::now($currentTimezone);
            $currentTz = date_default_timezone_get();
            $user->password = Hash::make($request->password);
            $user->force_reset_flag = "N";
            $user->last_update_date = $date;
            $user->updated_timezone = $currentTz;
            $user->last_updated_by = $user->email;
            $user->save();
            return response()->json(['message' => 'Successfully Reset Password']);

        } else {
            return response()->json(['error' => 'Invalid user'], 401);
        }

    }

    public function getUserDetails()
    {
        $user = auth()->user();
        $user = CxsUser::with('company')->find($user->id);
        $zohoService = new ZohoService();
        $accessToken = $zohoService->refreshAccessToken();
        $subscriptionIds = DB::table('cxs_licensed_products')
            ->where('user_id', $user->id)
            ->where('company_id', $user->company_id)
            ->pluck('subscription_id');

        $formattedSubscriptions = [];
        foreach ($subscriptionIds as $subscriptionId) {
            $subscription = $zohoService->getSelectedSubscriptions($accessToken, "subscriptions/{$subscriptionId}");
            $subscription = $subscription['subscription'];
            $formattedSubscriptions[] = [
                'plan_name' => $subscription["name"],
                'plan_type' => $subscription["interval_unit"] === 'months' ? 'Monthly' : 'Yearly',
                'next_billing_at' => isset($subscription["next_billing_at"]) ? date('m/d/Y', strtotime($subscription["next_billing_at"])) : "",
                'amount' => number_format($subscription["amount"], 2),
            ];
        }
        // Assuming you have these relations and fields in your user model
        $userData = [
            'personal_info' => [
                'id' => $user->id,
                'name' => $user->full_name,
                'email' => $user->email,
                'image' => $user->image_name,
                'role' => $user->user_role,
                'user_plan' => $user->user_plan,
                'status' => $user->status,
                'creation_date' => $user->creation_date,
                'last_login' => $user->last_login_at ? date('M d, Y H:i', strtotime($user->last_login_at)) : 'Never',
            ],
            'company_info' => [
                'company_name' => $user->company->company_name ?? '',
                'company_logo' => $user->company->company_logo ?? '',
                'company_address' => $user->company->address_line1 ?? '' . $user->company->address_line2 ?? '' . $user->company->address_line3 ?? '' . $user->company->state ?? '' . $user->company->county ?? '' . $user->company->zip ?? '',
                'account_status' => $user->company->account_status ?? '',
                'is_close_request' => $user->company->is_close_request ?? '',
            ],
            'subscription_info' => $formattedSubscriptions
        ];

        return response()->json($userData);
    }

    public function logout(Request $request)
    {
        auth()->logout();
        return response()->json(['message' => 'Successfully logged out']);
    }
}
