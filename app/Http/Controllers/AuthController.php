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



class AuthController extends Controller
{
    protected $zohoService;
    protected $client;
    use GlobalVariablesTrait;

    public function __construct(ZohoService $zohoService)
    {
        $this->zohoService = $zohoService;
    }
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:cxs_user',
            'password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $user = CxsUser::create([
            'full_name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'last_updated_by' => ''
        ]);
        // Get the authenticated user
        $user = Auth::user();

        $token = $user->createToken('Personal Access Token')->accessToken;
        // Return user details and token
        return response()->json([
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    public function signup(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'company_name' => 'required|string|max:255|unique:cxs_company',
                'email' => 'required|string|email|max:255|unique:cxs_user',
                'plan' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json($validator->errors(), 422);
            }
            $domain_arr = explode("@", $request->email);
            $display_name = ucwords($domain_arr[0]);
            $domain = $domain_arr[1];
            $data = [
                "customer" => ["display_name" => $display_name, "company_name" => $request->company_name, "email" => $request->email],
                "plan" => ["plan_code" => $request->plan],
                "auto_collect" => false,
                "trial_days" => 14
            ];
            $accessToken = $this->zohoService->refreshAccessToken();
            /*************Create Subscription*************/
            $subscription_data = $this->zohoService->createSubscription($accessToken, $data);
            // $error = $subscription_data->getData();
            // if($error->code == 400){
            //     return response()->json(['error' => $error->error], 400);
            // }

            $create_user = $this->createZoho($subscription_data['subscription']);

            return response()->json(['subscription_details' => $subscription_data['subscription']['subscription_id']], 200);
        } catch (QueryException $e) {
            // Log the SQL error for debugging
            \Log::error($e->getMessage());

            // Return a user-friendly response
            return response()->json(['message' => $e->getMessage()], 500);
        }

    }
    public function createZoho($subscription_details)
    {

        $ArrLicenseProduct = [];
        $user_email = $subscription_details["customer"]["email"];
        $first_name_arr = explode("@", $user_email);
        $first_name = $first_name_arr[0];
        $last_name = $subscription_details["customer"]["last_name"];
        $full_name = $first_name . " " . $last_name;

        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone

        // Using DateTime
        $date = new DateTime('now', new DateTimeZone($currentTimezone));
        $date = Carbon::now($currentTimezone);
        $currentTz = date_default_timezone_get();
        $decryptedPassword = $this->randomPassword(8);

        // Create User
        $user = new CxsUser();
        $user->email = strtolower($user_email);
        $user->OTP = $decryptedPassword;
        $user->user_plan = 'ENTERPRISE';
        $user->company_name = ucwords($subscription_details["customer"]["company_name"]);
        $user->login_source = "Coexsys";
        $user->user_status = "Active";
        $user->user_role = "Admin";
        $user->user_type = "Try";
        $user->image_name = '';
        $user->full_name = isset($full_name) ? ucwords($full_name) : '';
        $user->mfa_flag = 'N';
        $user->force_reset_flag = 'Y';
        $user->message_center_flag = 'N';
        $user->announcement_flag = 'N';
        $user->company_id = $subscription_details["customer_id"];
        $user->user_timezone = $currentTz;
        $user->attendance_type = '';
        $user->creation_date = $date;
        $user->created_by = $user_email;
        $user->last_updated_by = $user_email;
        $user->last_update_date = $date;
        $user->updated_timezone = $currentTz;
        $user->is_try_buy = "Try";
        $user->save();

        // Create Company
        $company = new Company();
        $company->id = $subscription_details["customer_id"];
        $company->company_name = ucwords($subscription_details["customer"]["company_name"]);
        $company->company_logo = "";
        $company->account_status = "Active";
        $company->created_by = $user_email;
        $company->last_udpated_by = $user_email;
        $company->creation_date = $date;
        $company->last_update_date = $date;
        $company->created_timezone = $currentTz;
        $company->updated_timezone = $currentTz;
        $company->save();

        // Insert Company Default Values for Dropdown
        $this->insertCompanyDefaults($user, $currentTz);

        // Create License
        // if (!empty($ArrLicenseProduct)) {
        $license = $this->createLicense($subscription_details, $user->id);
        // }

        // Create Employee if required
        // if ($user->id > 0 && !empty($ArrLicenseProduct) && $this->isAttendancePlan($ArrLicenseProduct['plan_name'], $user['user_plan'])) {
        //     $this->createEmployee($user->id, $user, $user['company_id']);
        // }

        // Send Confirmation Email
        $link = env('UI_URL') . "auth/forgot-password/" . md5($user->id) . "/" . md5(time()) . "/";

        $userDetails = ["id" => $user->id, "OTP" => $decryptedPassword, "user_email" => $user['email'], "full_name" => $user['full_name'], "subscription_id" => $subscription_details['subscription_id'], "plan_name" => $subscription_details["plan"]["name"], "plan_price" => $subscription_details["plan"]["price"], "interval_unit" => $subscription_details["interval_unit"], 'trial_ends_at' => $license['trial_ends_at'], 'trial_remaining_days' => $license['trial_remaining_days'], 'link' => $link];
        Mail::to($user['email'])
            ->cc('kaveri.nagunuri@coexsys.com')  // CC the user
            ->send(new SendConfirmationMail($userDetails));
        return response()->json(['status' => 'success', 'user_id' => $user->id]);
    }

    function randomPassword($pass_length = 5)
    {
        $alphabet = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890';
        $pass = []; //remember to declare $pass as an array
        $alphaLength = strlen($alphabet) - 1; //put the length -1 in cache
        for ($i = 0; $i < $pass_length; $i++) {
            $n = rand(0, $alphaLength);
            $pass[] = $alphabet[$n];
        }
        return implode($pass); //turn the array into a string
    }

    protected function insertCompanyDefaults($user, $currentTz)
    {
        $timestamp = Carbon::now(); // Current timestamp to set creation and update times
        $roles = $this->getCxsRoleArray();

        if (isset($roles) && count($roles) > 0) {
            $roleData = [];
            foreach ($roles as $role) {
                $roleData[] = [
                    'name' => $role,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_role')->insert($roleData); // Insert into cxs_role table
        }
        $functional_areas = $this->getCxsFunctionalAreaArray();
        if (isset($functional_areas) && count($functional_areas) > 0) {
            $functionalAreaData = [];
            foreach ($functional_areas as $functional_area) {
                $functionalAreaData[] = [
                    'name' => $functional_area,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_functional_area')->insert($functionalAreaData); // Insert into cxs_functional_area table
        }
        $requirement_types = $this->getCxsRequirementTypeArray();
        if (isset($requirement_types) && count($requirement_types) > 0) {
            $requirementTypeData = [];
            foreach ($requirement_types as $requirement_type) {
                $requirementTypeData[] = [
                    'name' => $requirement_type,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_requirement_type')->insert($requirementTypeData); // Insert into cxs_requirement_type table
        }
        $requirement_type_categories = $this->getCxsExpenditureTypeCategoryArray();
        if (isset($requirement_type_categories) && count($requirement_type_categories) > 0) {
            $expenditureTypeCategoryData = [];
            foreach ($requirement_type_categories as $expenditure_type_category) {
                $expenditureTypeCategoryData[] = [
                    'exp_type_category_name' => $expenditure_type_category,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_expenditure_type_category')->insert($expenditureTypeCategoryData); // Insert into cxs_expenditure_type_category table
        }
        $requirement_document_types = $this->getCxsDocumentTypeArray();
        if (isset($requirement_document_types) && count($requirement_document_types) > 0) {
            $documentTypeData = [];
            foreach ($requirement_document_types as $document_type) {
                $documentTypeData[] = [
                    'name' => $document_type,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_document_type')->insert($documentTypeData); // Insert into cxs_document_type table
        }
        $business_values = $this->getCxsBusinessValueArray();
        if (isset($business_values) && count($business_values) > 0) {
            $businessValueData = [];
            foreach ($business_values as $business_value) {
                $businessValueData[] = [
                    'name' => $business_value,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_business_value')->insert($businessValueData); // Insert into cxs_business_value table
        }

    }

    protected function createLicense($ArrLicenseProduct, $userId)
    {
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        // Using DateTime
        $date = new DateTime('now', new DateTimeZone($currentTimezone));
        $date = Carbon::now($currentTimezone);
        $currentTz = date_default_timezone_get();
        $insArr = [
            'attendance_flag' => 'N',
            'issue_tracking_flag' => $ArrLicenseProduct['issue_tracking_flag'] ?? 'N',
            'timekeeping_flag' => $ArrLicenseProduct['timekeeping_flag'] ?? 'N',
            'projects_flag' => $ArrLicenseProduct['projects_flag'] ?? 'Y',
            'expense_flag' => $ArrLicenseProduct['expense_flag'] ?? 'N',
            'invoicing_flag' => $ArrLicenseProduct['invoicing_flag'] ?? 'N',
            'subscription_id' => $ArrLicenseProduct['subscription_id'],
            'proudct_id' => $ArrLicenseProduct['product_id'],
            'product_name' => $ArrLicenseProduct['product_name'],
            'plan_name' => $ArrLicenseProduct["plan"]["name"],
            'plan_code' => $ArrLicenseProduct["plan"]["plan_code"],
            'customer_id' => $ArrLicenseProduct['customer_id'],
            'account_status' => "Active",
            'plan_price' => $ArrLicenseProduct["plan"]["price"],
            'interval_unit' => $ArrLicenseProduct['interval_unit'],
            'trial_ends_at' => ($ArrLicenseProduct['status'] == 'live') ? "" : $ArrLicenseProduct['trial_ends_at'],
            'trial_remaining_days' => ($ArrLicenseProduct['status'] == 'live') ? 0 : $ArrLicenseProduct['trial_remaining_days'],
            // 'trial_ends_at' => $ArrLicenseProduct['trial_ends_at'],
            // 'trial_remaining_days' => $ArrLicenseProduct['trial_remaining_days'],
            'subscription_number' => $ArrLicenseProduct['subscription_number'],
            'zoho_subscription_status' => $ArrLicenseProduct['status'],
            'user_id' => $userId,
            'company_id' => $ArrLicenseProduct["customer_id"],
            'last_udpated_by' => $ArrLicenseProduct["customer"]["email"],
            'last_update_date' => $date,
            'updated_timezone' => $currentTz
        ];
        // Check if record exists
        $licensedProduct = DB::table('cxs_licensed_products')->select('*')->where('user_id', $userId)->first();
        if ($licensedProduct) {
            // Update the existing record
            DB::table('cxs_licensed_products')->where('user_id', $userId)->update([$insArr]);
        } else {
            // Insert new record
            $insArr['created_by'] = $ArrLicenseProduct["customer"]["email"];
            $insArr['creation_date'] = $date;
            $insArr['created_timezone'] = $currentTz;
            DB::table('cxs_licensed_products')->insert($insArr);
        }

        // Save Entry in Licensed Product Subscriptions Table
        DB::table('cxs_licensed_products_subscription')->insert([
            'user_id' => $userId,
            'plan_name' => $ArrLicenseProduct["plan"]["name"],
            'plan_code' => $ArrLicenseProduct['plan']['plan_code'],
            'company_id' => $ArrLicenseProduct['customer_id'],
            'created_by' => $ArrLicenseProduct["customer"]["email"],
            'creation_date' => $date,
            'created_timezone' => $currentTz,
            'last_udpated_by' => $ArrLicenseProduct["customer"]["email"],
            'last_update_date' => $date,
            'updated_timezone' => $currentTz
        ]);
        return $insArr;
    }

    protected function isAttendancePlan($planName, $userPlan)
    {
        $attendancePlans = [
            "PMS Monthly",
            "PMS - Yearly",
            "PMS Monthly with Document Storage",
            "PMS Yearly with Document Repository"
        ];
        return in_array($planName, $attendancePlans) || in_array($userPlan, $attendancePlans);
    }

    protected function createEmployee($userId, $ArrUsers, $companyId)
    {
        $insArr = [];
        $insArr['user_id'] = $userId;
        $insArr['start_date'] = date('Y-m-d');
        $insArr['first_name'] = isset($ArrUsers['full_name']) ? ucwords($ArrUsers['full_name']) : '';
        $insArr['supervisor_id'] = 0;
        $insArr['exempt_flag'] = "Y";
        $insArr['email'] = strtolower($ArrUsers['user_email']);
        $insArr['company_id'] = $ArrUsers['company_id'];
        $insArr['creation_date'] = $ArrUsers['creation_date'];
        $insArr['created_timezone'] = $ArrUsers['created_timezone'];
        $insArr['created_by'] = $ArrUsers['created_by'];
        $insArr['last_update_date'] = $ArrUsers['last_update_date'];
        $insArr['updated_timezone'] = $ArrUsers['updated_timezone'];
        $insArr['last_udpated_by'] = $ArrUsers['last_udpated_by'];
        $employee = DB::table('cxs_employee')->insert($insArr);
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
        if ($user->user_status !== 'Active') {
            return response()->json([
                'name' => 'Bad Request',
                'target' => 'email',
                'message' => 'Account is not active. Please contact administrator.'
            ], 400);
        }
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
                'message' => 'An error occurred while fetching subscription or license details.',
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
            if ($user->user_type == "Try") {
                $subscriptionDetails = DB::table('cxs_licensed_products')->where('user_id', $user->id)->first();
                if (!$subscriptionDetails) {
                    throw new \Exception('No subscription assigned. Please contact the site administrator.');
                }
                $subscriptionId = $subscriptionDetails->subscription_id;
                $zohoService = new ZohoService();
                $accessToken = $zohoService->refreshAccessToken();

                $subscription = $zohoService->getSelectedSubscriptions($accessToken, "subscriptions/{$subscriptionId}");
                if (!isset($subscription['subscription']['status'])) {
                    throw new \Exception("Subscription status is not available. Please try again later.", 400);
                }
                $subscription = $subscription['subscription'];
                $status = $subscription['status'];
                switch ($status) {
                    case 'live':
                        $user['is_trial'] = false;
                        $this->postUpdatesOnUpgradeSubscription($subscription, $user);
                        break;

                    case 'trial':
                        $user['is_trial'] = true;
                        $user['trial_remaining_days'] = $subscription['trial_remaining_days'] ?? 0;
                        break;

                    case 'trial_expired':
                    case 'expired':
                        $user['is_trial'] = true;
                        $user['trial_remaining_days'] = 0;
                        throw new \Exception("Your trial has expired. Please upgrade your subscription.", 403);

                    default:
                        throw new \Exception("Invalid subscription status: {$status}", 400);
                }
            } else {
                $user['is_trial'] = false;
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
                'last_billing_at' => $subscriptionDetails["last_billing_at"],
                'next_billing_at' => $subscriptionDetails["next_billing_at"],
                'invoice_type' => "invoice",
                'trx_number' => $subscriptionDetails["child_invoice_id"],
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
