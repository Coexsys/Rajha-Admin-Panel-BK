<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\License;
use Auth;
use Illuminate\Support\Facades\DB; // For querying the database
use App\Services\ZohoService; // Create a service class to handle Zoho API calls

use Carbon\Carbon;
use DateTime;
use DateTimeZone;
use App\Models\CxsUser;
use App\Models\Company;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;
use App\Models\LicensedProduct;


class LicenseController extends Controller
{
    protected $client;

    public function __construct()
    {
        $this->client = new Client(); // Or inject it in the constructor
    }

    public function index()
    {
        // Get logged-in user details
        $user = Auth::user();
        $company_id = $user->company_id; // Assuming you have company_id in the User model

        // Initialize variables
        $total_licenses = 0;
        $licenses_available = 0;
        $licenses_used = 0;
        // dd( $licenseData = License::orderBy('next_billing_at', 'DESC')
        // ->where('company_id', $company_id)
        // ->get());
        $licenseData = License::orderBy('next_billing_at', 'DESC')
            ->where('company_id', $company_id)
            // ->where('user_id', $user->id)
            ->get()
            ->groupBy('plan_type')
            ->map(function ($group) {
                $plans = [];

                foreach ($group as $license) {
                    $planCode = $license->plan_code;

                    // Check if the plan_code already exists in the plans array
                    if (isset($plans[$planCode])) {
                        // Increment the existing total_licenses and update other counts
                        $plans[$planCode]['total_licenses'] += $license->total_licenses;
                        $plans[$planCode]['licenses_available'] += $license->licenses_available;
                        $plans[$planCode]['licenses_used'] += $license->licenses_used;
                    } else {
                        // If plan_code does not exist, add it as a new entry
                        $plans[$planCode] = [
                            'total_licenses' => $license->total_licenses,
                            'plan_name' => $license->plan_name,
                            'plan_code' => $license->plan_code,
                            'licenses_available' => $license->licenses_available,
                            'licenses_used' => $license->licenses_used,
                            'subscription_id' => $license->subscription_id
                        ];
                    }
                }

                return array_values($plans); // Return as indexed array
            });

        // Convert to JSON format or work with the array as needed
        $total_licenses = collect($licenseData)->flatten(1)->sum('total_licenses');
        $licenses_available = collect($licenseData)->flatten(1)->sum('licenses_available');
        $licenses_used = collect($licenseData)->flatten(1)->sum('licenses_used');

        // Return the data as a JSON response
        return response()->json([
            'total_licenses' => $total_licenses,
            'licenses_available' => $licenses_available,
            'licenses_used' => $licenses_used,
            'plan_data' => $licenseData->toArray(),
        ]);

    }
    public function getNextPaymentDetails()
    {
        $user_id = Auth::user()->id; // Assuming you are using Laravel's authentication
        $company_id = Auth::user()->company_id;

        // Fetch the customer card details
        $zohoService = new ZohoService();
        $accessToken = $zohoService->refreshAccessToken();
        $customer_card_id = DB::table('cxs_licensed_products')
            ->where('company_id', $company_id)
            ->value('card_id');

        if ($customer_card_id) {
            try {
                $response = $zohoService->getCardDetails($accessToken, $company_id, $customer_card_id);
            
                // Convert JsonResponse to array
                if ($response instanceof \Illuminate\Http\JsonResponse) {
                    $card_details = $response->original; // Extract the array from JsonResponse
                } else {
                    $card_details = $response;
                }
            
                // Check if card exists
                if (isset($card_details["code"]) && $card_details["code"] == 0 && !empty($card_details["card"])) {
                    $card_type = ucwords($card_details["card"]["card_type"]);
                } else {
                    $card_type = "-"; // No card found
                }
            } catch (\Exception $e) {
                if ($e->getCode() == 404) {
                    $card_type = "-"; // Assign "-" if 404 error occurs
                } else {
                    \Log::error("Error fetching card details: " . $e->getMessage());
                    $card_type = "-";
                }
            }
            
            // $card_details = $zohoService->getCardDetails($accessToken, $company_id, $customer_card_id);
            // if ($card_details instanceof JsonResponse) {
            //     $error = JsonResponseHandler::getErrorCode($card_details);
            //     // error will be 1002
            // }
            //             if (!$card_details['success']) {
            //     $card_type = "-";                
            // }
            
            // $card_type = $card_details["code"] == 0 && (count($card_details["card"]) > 0)
            //     ? ucwords($card_details["card"]["card_type"])
            //     : '-';
        } else {
            $subscriptionId = DB::table('cxs_licensed_products')
                ->where('company_id', $company_id)
                ->value('subscription_id');

            $subscription = $zohoService->getSelectedSubscriptions($accessToken, "subscriptions/{$subscriptionId}");
            $subscription = $subscription['subscription'];
            if (isset($subscription["card"])) {
                // Update the existing record
                DB::table('cxs_licensed_products')->where('subscription_id', $subscription['subscription_id'])->update(["card_id" => $subscription["card"]["card_id"]]);
                $card_type = ucwords($subscription["card"]["card_type"]);
            } else {
                $card_type = "-";
            }

        }
        // Fetch licenses from database
        $licenses = DB::table('cxs_manage_licenses')
            // ->where('user_id', $user_id)
            ->where('company_id', $company_id)
            ->get();
        $licenseArray = [];
        foreach ($licenses as $license) {
            $licenseArray[$license->plan_code] = $license->total_licenses;
        }

        $PlanLicenses = DB::table('cxs_manage_licenses')
            // ->where('user_id', $user_id)
            ->where('company_id', $company_id)
            ->get()
            ->keyBy('plan_type');

        // $accessToken = $zohoService->refreshAccessToken();
        /*************get Live Subscription*************/
        $subscriptions = $zohoService->getLiveSubscriptions($accessToken, $company_id);
        // dd($subscriptions['subscriptions']);
        if (!$subscriptions || !isset($subscriptions['subscriptions'])) {
            return response()->json([
                'error' => 'Failed to fetch subscription data'
            ], 400);
        }
        $formattedSubscriptions = [];
        foreach ($subscriptions['subscriptions'] as $subscription) {
            $formattedSubscriptions[] = [
                'plan_name' => $subscription['plan_name'],
                'plan_type' => $subscription['interval_unit'] === 'months' ? 'Monthly' : 'Yearly',
                'next_billing_at' => date('m/d/Y', strtotime($subscription['next_billing_at'])),
                'total_licenses' => $licenseArray[$subscription['plan_code']] ?? 0,
                'amount' => number_format($subscription['amount'], 2),
                'payment_method' => $card_type
            ];
        }

        return response()->json([
            'next_payment_details' => $formattedSubscriptions,
            'subscriptions' => $subscriptions,
            'licenses' => $PlanLicenses,
            'card_type' => $card_type
        ]);


    }
    public function getSubscriptionDetails(Request $request)
    {
        $request->validate([
            'subscription_id' => 'required|string',
        ]);
        $zohoService = new ZohoService();
        $accessToken = $zohoService->refreshAccessToken();


        $subscriptionId = $request->input('subscription_id');

        $results = $zohoService->getSelectedSubscriptions($accessToken, "subscriptions/{$subscriptionId}");
        $succ = 0;

        $next_billing_date = "";
        $card_type = "NA";
        $card_number = "************";
        $card_expiry_date = "";


        if ($results['code'] == 0) {

            $date = isset($results['subscription']['next_billing_at']) ? Carbon::parse($results['subscription']['next_billing_at']) : ""; // You can use any date here
            $next_billing_date = ($date != "") ? $date->format('m/d/Y') : "";
            $amount = $results['subscription']['amount'];
            if (isset($results['subscription']['card'])) {
                $card_number .= $results['subscription']['card']['last_four_digits'];
                $card_expiry_date = $results['subscription']['card']['expiry_month'] . "/" . $results['subscription']['card']['expiry_year'];
            }
            $planDetails['Name'] = $results['subscription']['plan']['name'];
            $planDetails['Code'] = $results['subscription']['plan']['plan_code'];
            $planDetails['Description'] = $results['subscription']['plan']['description'];
            $planDetails['Type'] = ($results['subscription']['interval_unit'] == 'years' ? 'Yearly' : "Monthly");
            $planDetails['Status'] = $results['subscription']['status'];


            $customer_id = $results['subscription']['customer']['customer_id'];

            $results = $zohoService->getSelectedSubscriptions($accessToken, "transactions?customer_id={$customer_id}&subscription_id={$subscriptionId}&filter_by=TransactionType.All");

            $transaction_data = $results['transactions'];

            foreach ($transaction_data as $transaction) {
                $date = Carbon::parse($transaction['date']); // You can use any date here
                $date = $date->format('m/d/Y');
                $transactionList[] = [
                    'transaction_id' => $transaction['transaction_id'],
                    'reference_id' => $transaction['reference_id'],
                    'date' => $date,
                    'type' => $transaction['type'],
                    'status' => strtoupper($transaction['status']),
                    'amount' => number_format($transaction['amount'], 2),
                ];
            }

            $succ = 1;
        }

        return response()->json([
            "succ" => $succ,
            "next_billing_date" => $next_billing_date,
            "amount" => number_format($amount, 2),
            "card_type" => $card_type,
            "card_number" => $card_number,
            "card_expiry_date" => $card_expiry_date,
            "purchaseHistory" => $transactionList,
            'planDetails' => $planDetails
        ]);
    }

    public function buy(Request $request)
    {
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone

        // Using DateTime
        $date = new DateTime('now', new DateTimeZone($currentTimezone));
        $curTime = Carbon::now($currentTimezone);
        $currTz = date_default_timezone_get();
        $request->validate([
            'planCode' => 'required|string',
            'planQnt' => 'required|integer|min:1',
        ]);

        $userId = Auth::user()->id;
        $companyId = Auth::user()->company_id;
        $plan_code = $request->input('planCode');
        $qty = $request->input('planQnt');
        $licensedProduct = DB::table('cxs_licensed_products')->where('company_id', $companyId)
            // ->where('user_id', $userId)
            ->first();
        if (!$licensedProduct) {
            return response()->json(['success' => false, 'message' => 'Licensed product not found']);
        }

        $customer_id = $licensedProduct->customer_id;
        $card_id = $licensedProduct->card_id;
        $old_plan_code = $licensedProduct->plan_code;
        $old_subscription_id = $licensedProduct->subscription_id;
        $old_zoho_subscription_status = $licensedProduct->zoho_subscription_status;
        if ($card_id == null) {
            return response()->json([
                'error' => 'Subscription does not have any card attached. Please update payment details first.',
                'message' => 'Subscription does not have any card attached. Please update payment details first.'
            ], 400);
        }

        if ($plan_code && $qty > 0) {
            $manageLicense = DB::table('cxs_manage_licenses')->where('plan_code', $plan_code)
                // ->where('user_id', $userId)
                ->where('company_id', $companyId)
                ->first();
            if ($manageLicense) {
                $subscription_id = $manageLicense->subscription_id;
                $existing_total_licenses = $manageLicense->total_licenses;
                $new_qty = $qty + $existing_total_licenses;

                $sub_data = [
                    "customer_id" => $customer_id,
                    "card_id" => $card_id,
                    "subscription_id" => $subscription_id,
                    "plan_code" => $plan_code,
                    "qty" => $new_qty,
                ];
                $zohoService = new ZohoService();
                $accessToken = $zohoService->refreshAccessToken();
                $result = $zohoService->processZohoSubscription($accessToken, "update", $sub_data);
                $resultArray = json_decode(json_encode($result), true); // Convert to array
                /*************Update Subscription*************/

                if (isset($resultArray["code"]) && $resultArray["code"] == "0") {
                    $this->handleExistingLicense($resultArray, $qty, $curTime, $currTz, $companyId);
                    return response()->json(['success' => true, 'message' => 'New License bought Successfully']);

                } else {
                    $responseData = json_decode($resultArray['original']['response'], true);

                    // Extract the "message"
                    $invalidCardMessage = $responseData['message'] ?? 'Message not found';
                    return response()->json([
                        'error' => 'An error occurred while Creating the License.',
                        'message' => $invalidCardMessage
                    ], 400);
                }
            } else {
                if ($old_zoho_subscription_status == "trial" && $old_plan_code == $plan_code) {
                    /*************Update Old Subscription (Created when Signup)*************/

                    /*
                        Check if license_product has Trial Plan or not i.e. First Time Buy New Lincense
                            => if trial than Update Subscription of an existing plan to Live with selected quantities. 
                            => Insert this record in Manage License table.
                    */

                    $sub_data = [
                        "customer_id" => $customer_id,
                        "card_id" => $card_id,
                        "subscription_id" => $old_subscription_id,
                        "plan_code" => $old_plan_code,
                        "qty" => $qty,
                        "live_flag" => true
                    ];
                    $zohoService = new ZohoService();
                    $accessToken = $zohoService->refreshAccessToken();
                    $result = $zohoService->processZohoSubscription($accessToken, "update", $sub_data);
                    $resultArray = json_decode(json_encode($result), true); // Convert to array
                    if (isset($resultArray["code"]) && $resultArray["code"] == "0") {
                        $this->handleNewLicense($resultArray, $qty, $curTime, $currTz, $companyId, $old_subscription_id);
                        return response()->json(['success' => true, 'message' => 'New License bought Successfully']);
                    } else {
                        $responseData = json_decode($resultArray['original']['response'], true);

                        // Extract the "message"
                        $invalidCardMessage = $responseData['message'] ?? 'Message not found';
                        return response()->json([
                            'error' => 'An error occurred while Creating the License.',
                            'message' => $invalidCardMessage
                        ], 400);
                    }
                } else {
                    $sub_data = [
                        "customer_id" => $customer_id,
                        "card_id" => $card_id,
                        "subscription_id" => "",
                        "plan_code" => $plan_code,
                        "qty" => $qty
                    ];
                    $zohoService = new ZohoService();
                    $accessToken = $zohoService->refreshAccessToken();
                    $result = $zohoService->processZohoSubscription($accessToken, "create", $sub_data);
                    $resultArray = json_decode(json_encode($result), true); // Convert to array
                    if (isset($resultArray['code']) && $resultArray['code'] == 102037) {
                        return response()->json([
                            'error' => 'Unable to create more than 50 subscriptions in test organizations.',
                            'message' => $resultArray['message']
                        ], 400);
                    } else if (isset($resultArray['code']) && $resultArray['code'] == 0) {
                        $this->handleNewLicense($resultArray, $qty, $curTime, $currTz, $companyId, $old_subscription_id);
                        return response()->json(['success' => true, 'message' => 'New License bought Successfully']);
                    } else {
                        return response()->json([
                            'error' => 'An error occurred while updating the subscription.',
                            'message' => $resultArray['message'] ?? 'Unknown error.'
                        ], 400);
                    }

                }
            }
        }

        return response()->json(['success' => false, 'message' => 'Unable to process your request.']);
    }

    protected function handleExistingLicense($result, $qty, $curTime, $currTz, $companyId)
    {
        // Save data to manage license and history tables
        $userId = Auth::user()->id;
        $companyName = DB::table('cxs_company')
            ->where('id', $companyId)
            ->value('company_name');
        $subscription_details = $result["subscription"];

        $planName = $subscription_details["plan"]["name"];
        $planCode = $subscription_details["plan"]["plan_code"];
        $planType = $subscription_details["interval_unit"];
        $subscriptionId = $subscription_details["subscription_id"];
        $subscriptionNumber = $subscription_details["subscription_number"];
        $lastBillingAt = $subscription_details["last_billing_at"];
        $nextBillingAt = $subscription_details["next_billing_at"];
        $invoiceType = "invoice";
        $trxNumber = $subscription_details["child_invoice_id"];
        $pgwConfirmation = "";

        $intervalUnit = $subscription_details["interval_unit"];
        $planPrice = $subscription_details["plan"]["price"];
        $amount = $subscription_details["amount"];
        $totalLicenses = $subscription_details["plan"]["quantity"];

        // Store session plan data
        Session::push('plan_confirm_buy', [
            "type" => $intervalUnit,
            "name" => $planName,
            "price" => $planPrice,
            "qty" => $qty,
            "total_price" => number_format($qty * $planPrice, 2)
        ]);

        /*********************** Save Data to Manage License Table **************************/

        $license = DB::table('cxs_manage_licenses')
            ->where('plan_code', $planCode)
            // ->where('user_id', $userId)
            ->where('company_id', $companyId)
            ->first();

        $existingTotalLicenses = $license->total_licenses ?? 0;
        $existingLicensesAvailable = $license->licenses_available ?? 0;
        $existingLicensesUsed = $license->licenses_used ?? 0;

        $newTotalLicenses = $totalLicenses;
        $newLicensesAvailable = $existingLicensesAvailable + $qty;

        $licenseData = [
            'total_licenses' => $newTotalLicenses,
            'licenses_available' => $newLicensesAvailable,
            'company_id' => $companyId,
            'last_update_date' => Carbon::now(),
            'updated_timezone' => Session::get('timezone', 'UTC'),
            'last_udpated_by' => Auth::user()->email,

        ];

        if ($license) {
            DB::table('cxs_manage_licenses')
                ->where('plan_code', $planCode)
                // ->where('user_id', $userId)
                ->where('company_id', $companyId)
                ->update($licenseData);
        } else {
            $licenseData['user_id'] = $userId;
            DB::table('cxs_manage_licenses')->insert($licenseData);
        }

        /*********************** Save Data to Manage License History Table **************************/

        $historyData = [
            'user_id' => $userId,
            'company_name' => $companyName,
            'plan_name' => $planName,
            'plan_code' => $planCode,
            'plan_type' => $planType,
            'subscription_id' => $subscriptionId,
            'subscription_number' => $subscriptionNumber,
            'pgw_confirmation' => $pgwConfirmation,
            'last_billing_at' => $lastBillingAt ?: null,
            'next_billing_at' => $nextBillingAt ?: null,  // Convert empty string to null
            'invoice_type' => $invoiceType,
            'trx_number' => $trxNumber,
            'total_licenses' => $newTotalLicenses,
            'licenses_available' => $newLicensesAvailable,
            'licenses_used' => $existingLicensesUsed,
            'company_id' => $companyId,
            'transaction_type' => 'buy',
            'creation_date' => Carbon::now(),
            'created_timezone' => $currTz,
            'created_by' => Auth::user()->email,
            'last_update_date' => Carbon::now(),
            'updated_timezone' => $currTz,
            'last_udpated_by' => Auth::user()->email,
        ];

        DB::table('cxs_manage_licenses_history')->insert($historyData);
        return true;
    }
    protected function handleNewLicense($result, $qty, $curTime, $currTz, $companyId, $old_subscription_id = null)
    {
        // Save data to manage license and history tables
        $userId = Auth::user()->id;
        $companyName = DB::table('cxs_company')
            ->where('id', $companyId)
            ->value('company_name');
        $subscription_details = $result["subscription"];

        $planName = $subscription_details["plan"]["name"];
        $planCode = $subscription_details["plan"]["plan_code"];
        $planType = $subscription_details["interval_unit"];
        $subscriptionId = $subscription_details["subscription_id"];
        $subscriptionNumber = $subscription_details["subscription_number"];
        $lastBillingAt = $subscription_details["last_billing_at"];
        $nextBillingAt = $subscription_details["next_billing_at"];
        $invoiceType = "invoice";
        $trxNumber = $subscription_details["child_invoice_id"];
        $pgwConfirmation = "";

        $intervalUnit = $subscription_details["interval_unit"];
        $planPrice = $subscription_details["plan"]["price"];
        $amount = $subscription_details["amount"];
        $totalLicenses = $subscription_details["plan"]["quantity"];

        // Store session plan data
        Session::push('plan_confirm_buy', [
            "type" => $intervalUnit,
            "name" => $planName,
            "price" => $planPrice,
            "qty" => $qty,
            "total_price" => number_format($qty * $planPrice, 2)
        ]);

        // Get Gateway Transaction Id
        $pgwConfirmation = "";
        $creditNoteId = "";
        $zohoService = new ZohoService();
        $accessToken = $zohoService->refreshAccessToken();
        $response = $zohoService->getInvoice($accessToken, $trxNumber);
        $gatewayResults = json_decode(json_encode($response), true); // Convert to array
        if ($gatewayResults['code'] == 0) {
            if (count($gatewayResults['invoice']['payments']) > 0) {
                $pgwConfirmation = $gatewayResults['invoice']['payments'][0]['gateway_transaction_id'];
            } else if (count($gatewayResults['invoice']['credits']) > 0) {
                $creditNoteId = $gatewayResults['invoice']['credits'][0]['creditnote_id'];
            }
        }
        if ($old_subscription_id) {
            /***********Update License Product***********/

            $updateData = [
                'zoho_subscription_status' => 'live',
                'trx_number' => $trxNumber,
                'status_date' => $curTime,
                'last_update_date' => $curTime,
                'updated_timezone' => $currTz,
                'last_udpated_by' => Auth::user()->email,
            ];

            // Conditionally add fields
            if (!empty($pgwConfirmation)) {
                $updateData['pgw_confirmation'] = $pgwConfirmation;
            }

            if (!empty($creditNoteId)) {
                $updateData['creditnote_id'] = $creditNoteId;
            }

            // Perform the update using Eloquent
            DB::table('cxs_licensed_products')
                ->where('subscription_id', $old_subscription_id)
                ->where('company_id', $companyId)
                ->update($updateData);

        }

        /*********************** Save Data to Manage License Table **************************/

        $licenseData = [
            'user_id' => $userId,
            'company_name' => $companyName,
            'plan_name' => $planName,
            'plan_code' => $planCode,
            'plan_type' => $planType,
            'subscription_id' => $subscriptionId,
            'subscription_number' => $subscriptionNumber,
            'pgw_confirmation' => $pgwConfirmation,
            'creditnote_id' => $creditNoteId,
            'trx_number' => $trxNumber,
            'total_licenses' => $totalLicenses,
            'licenses_available' => ($old_subscription_id != null) ? $totalLicenses : $totalLicenses - 1,
            'licenses_used' => ($old_subscription_id != null) ? 0 : 1,
            'action_type' => 'upgrade',
            'company_id' => $companyId,
            'creation_date' => $curTime,
            'created_by' => Auth::user()->email,
            'created_timezone' => $currTz,
            'last_update_date' => $curTime,
            'updated_timezone' => $currTz,
            'last_udpated_by' => Auth::user()->email,
        ];
        DB::table('cxs_manage_licenses')->insert($licenseData);

        /*********************** Save Data to Manage License History Table **************************/

        $historyData = [
            'user_id' => $userId,
            'company_name' => $companyName,
            'plan_name' => $planName,
            'plan_code' => $planCode,
            'plan_type' => $planType,
            'subscription_id' => $subscriptionId,
            'subscription_number' => $subscriptionNumber,
            'pgw_confirmation' => $pgwConfirmation,
            'last_billing_at' => $lastBillingAt ?: null,
            'next_billing_at' => $nextBillingAt ?: null,  // Convert empty string to null
            'invoice_type' => $invoiceType,
            'trx_number' => $trxNumber,
            'total_licenses' => $totalLicenses,
            'licenses_available' => $totalLicenses - 1,
            'licenses_used' => 1,
            'company_id' => $companyId,
            'transaction_type' => 'upgrade',
            'creation_date' => $curTime,
            'created_timezone' => $currTz,
            'created_by' => Auth::user()->email,
        ];

        DB::table('cxs_manage_licenses_history')->insert($historyData);
        // Update user type to "Buy" if not already
        $user = CxsUser::where('company_id', $companyId)->first();
        if ($user->user_type == 'Try') {
            $user->update([
                'user_type' => 'Buy',
                'last_update_date' => $curTime,
                'updated_timezone' => $currTz,
                'last_updated_by' => Auth::user()->email,
            ]);
        }
        return true;

    }

    public function remove(Request $request)
    {
        $succ = 0;
        $msg = "";
        $transaction_type = "";
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone

        // Using DateTime
        $date = new DateTime('now', new DateTimeZone($currentTimezone));
        $curTime = Carbon::now($currentTimezone);
        $currTz = date_default_timezone_get();

        $subscription_id = $request->input('subscription_id');
        $plan_code = $request->input('plan_code');
        $qty = intval($request->input('qty'));

        $user = Auth::user();
        $userId = $user['id'];
        $companyId = $user['company_id'];

        // Fetch customer data
        $customer = LicensedProduct::where('company_id', $companyId)
            // ->where('user_id', $userId)
            ->first();
        $customer_id = $customer->customer_id ?? null;
        $card_id = $customer->card_id ?? null;

        // Fetch existing licenses
        $license = License::where(['plan_code' => $plan_code])
            // ->where('user_id', $userId)
            ->where('subscription_id', $subscription_id)
            ->where('company_id', $companyId)
            ->first();

        $existing_licenses_available = $license ? $license["licenses_available"] : 0;
        $existing_licenses_used = $license ? $license["licenses_used"] : 0;
        $total_licenses = $license ? $license["total_licenses"] : 0;

        $new_licenses_available = $existing_licenses_available - $qty;
        $new_total_licenses = $total_licenses - $qty;
        
        $zohoService = new ZohoService();
        $accessToken = $zohoService->refreshAccessToken();

        if (!empty($plan_code) && $qty > 0 && $new_licenses_available >= 0) {
            if ($new_licenses_available == 0) {
                // Cancel subscription
                $result = $zohoService->cancelSubscription($accessToken, $subscription_id);
                // $resultArray = json_decode(json_encode($result), true); // Convert to array
                $transaction_type = "cancel";
            } else {
                // Update subscription
                $sub_data = [
                    'customer_id' => $customer_id,
                    'card_id' => $card_id,
                    'subscription_id' => $subscription_id,
                    'plan_code' => $plan_code,
                    'qty' => $new_licenses_available,
                ];
                $result = $zohoService->processZohoSubscription($accessToken, "update", $sub_data);
                $transaction_type = "remove";
            }

            // $result = $zohoService->processZohoSubscription($accessToken, "update", $sub_data);
            // $resultArray = json_decode(json_encode($result), true); // Convert to array


            $resultArray = json_decode(json_encode($result), true); // Convert to array
            if (isset($resultArray["code"]) && $resultArray["code"] == "0") {
                $this->saveLicenseData($result, $subscription_id, $transaction_type, $curTime, $currTz, $new_licenses_available, $existing_licenses_available, $existing_licenses_used, $new_total_licenses, $qty);

                if ($transaction_type == "cancel") {
                    $this->activateCompanyIfInactive($companyId, $curTime, $currTz);
                }
                return response()->json(['success' => true, 'message' => 'License removed Successfully']);
            } else {
                $responseData = json_decode($resultArray['original']['response'], true);

                // Extract the "message"
                $invalidCardMessage = $responseData['message'] ?? 'Message not found';
                return response()->json([
                    'error' => 'An error occurred while Creating the License.',
                    'message' => $invalidCardMessage
                ], 400);
            }
        } else {
            return response()->json([
                'success' => true,
                'message' => 'Cannot remove more licenses than available'
            ]);
        }

    }

    private function saveLicenseData($result, $subscription_id, $transaction_type, $curTime, $currTz, $new_licenses_available, $existing_licenses_available, $existing_licenses_used, $new_total_licenses, $qty)
    {
        $user = Auth::user();
        $userId = $user['id'];
        $companyId = $user['company_id'];
        $email = $user['email'] ?? '';
        $companyName = DB::table('cxs_company')
            ->where('id', $companyId)
            ->value('company_name');

        $plan_name = $result->subscription->plan->name;
        $plan_code = $result->subscription->plan->plan_code;
        $plan_type = $result->subscription->interval_unit;
        // $total_licenses = $result->subscription->plan->quantity;
        // $total_licenses = $total_licenses - $qty;
        // Update ManageLicense
        DB::table('cxs_manage_licenses')
            ->where('plan_code', $plan_code)
            // ->where('user_id', $userId)
            ->where('subscription_id', $subscription_id)
            ->update([
                'total_licenses' => $new_total_licenses,
                'licenses_available' => $new_licenses_available,
                'action_type' => $transaction_type == 'cancel' ? 'downgrade' : null,
                'last_update_date' => $curTime,
                'updated_timezone' => $currTz,
                'last_udpated_by' => $email,
            ]);
        // Save to license history table
        $historyData = [
            'user_id' => $userId,
            'company_name' => $companyName,
            'plan_name' => $plan_name,
            'plan_code' => $plan_code,
            'plan_type' => $plan_type,
            'subscription_id' => $result->subscription->subscription_id,
            'subscription_number' => $result->subscription->subscription_number,
            'invoice_type' => 'credit_memo',
            'total_licenses' => $new_total_licenses,
            'licenses_available' => $new_licenses_available,
            'licenses_used' => $existing_licenses_used,
            'company_id' => $companyId,
            'transaction_type' => $transaction_type,
            'creation_date' => $curTime,
            'created_timezone' => $currTz,
            'created_by' => $email,
            'last_update_date' => $curTime,
            'updated_timezone' => $currTz,
            'last_udpated_by' => $email,
        ];
        DB::table('cxs_manage_licenses_history')->insert($historyData);
        return true;
    }

    private function activateCompanyIfInactive($companyId, $curTime, $currTz)
    {
        $company = Company::find($companyId);

        if ($company->account_status == 'Inactive') {
            $company->update([
                'account_status' => 'Active',
                'last_update_date' => $curTime,
                'updated_timezone' => $currTz,
                'last_udpated_by' => Auth::user()->id,
            ]);
        }
    }


}


