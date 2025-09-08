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




class SignUpCopyController extends Controller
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
                'licenses' => 'required|integer|min:5',
            ]);

            if ($validator->fails()) {
                return response()->json($validator->errors(), 422);
            }
            $domain_arr = explode("@", $request->email);
            $display_name = ucwords($domain_arr[0]);
            $domain = $domain_arr[1];
            $data = [
                "customer" => ["display_name" => $display_name, "company_name" => $request->company_name, "email" => $request->email],
                "plan" => [
                    "plan_code" => $request->plan,
                    "quantity" => $request->licenses // Add licenses as quantity in the plan
                ],
                "auto_collect" => true,
                "billing_cycles" => 120, // This makes it non-renewing
                // "trial_days" => 14
            ];
            $accessToken = $this->zohoService->refreshAccessToken();
            /*************Create Subscription*************/
            $subscription_data = $this->zohoService->createSubscription($accessToken, $data);
            $resultArray = json_decode(json_encode($subscription_data), true); // Convert to array
            if (isset($resultArray["code"]) && $resultArray["code"] == "0") {
                $create_user = $this->createZoho($subscription_data['subscription']);

            } else {
                $responseData = json_decode($resultArray['original']['response'], true);

                // Extract the "message"
                $invalidCardMessage = $responseData['message'] ?? 'Message not found';
                return response()->json([
                    'error' => 'Failed to create Subscription',
                    'message' => $invalidCardMessage
                ], 400);
            }


            return response()->json(['subscription_details' => $subscription_data['subscription']['subscription_id']], 200);
        } catch (QueryException $e) {
            // Log the SQL error for debugging
            Log::error($e->getMessage());

            // Return a user-friendly response
            return response()->json(['message' => $e->getMessage()], 500);
        }

    }
    public function promotionSignUp(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'email' => 'required|string|email|max:255|unique:cxs_user',
                'plan_code' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json($validator->errors(), 422);
            }
            $email = $request["email"];
            // try {
            $zohoService = new ZohoService();
            $accessToken = $zohoService->refreshAccessToken();
            $customerDetails = $zohoService->getCustomerByEmail($accessToken, $email);
            if (empty($customerDetails['customers'])) {
                return response()->json(['message' => 'No customer found with this email'], 500);
            }

            $customerId = $customerDetails['customers'][0]['customer_id'];

            $subscription_data = $zohoService->getLiveSubscriptions($accessToken, $customerId);
            // dd($subscription_data['subscriptions'][0]['subscription_id']);
            $sub_data = [
                "customer_id" => $customerId,
                "subscription_id" => $subscription_data['subscriptions'][0]['subscription_id'],
                "plan_code" => $request["plan_code"],
                "auto_collect" => false, 
                // "qty" => 1,
            ];
            $result = $zohoService->processZohoSubscription($accessToken, "update", $sub_data);
            $promotionSubscription = json_decode(json_encode($result), true); // Convert to array

            $create_user = $this->createZoho($promotionSubscription['subscription']);

            return response()->json(['subscription_details' => $promotionSubscription['subscription']['subscription_id']], 200);
        } catch (QueryException $e) {
            // Log the SQL error for debugging
            Log::error($e->getMessage());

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
        $last_name = isset($subscription_details["customer"]["last_name"]) ? $subscription_details["customer"]["last_name"] : "";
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
        $user->company_id = $subscription_details["customer"]["customer_id"];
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
        $company->id = $subscription_details["customer"]["customer_id"];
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
        // $this->insertCompanyDefaults($user, $currentTz);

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
            // DB::table('cxs_expenditure_type_category')->insert($expenditureTypeCategoryData); // Insert into cxs_expenditure_type_category table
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
            // DB::table('cxs_document_type')->insert($documentTypeData); // Insert into cxs_document_type table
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
            // DB::table('cxs_business_value')->insert($businessValueData); // Insert into cxs_business_value table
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
}
