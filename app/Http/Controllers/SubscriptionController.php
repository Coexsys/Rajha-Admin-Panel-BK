<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseController as BaseController;
use App\Models\CxsUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;
use App\Services\ZohoService;
use DB;

class SubscriptionController extends BaseController
{
    protected $zohoService;
    public function __construct(ZohoService $zohoService)
    {
        $this->zohoService = $zohoService;
    }

    public function upgradeSubscription(Request $request)
    {

        // $validator = Validator::make($request->all(), [
        //     'card_number' => 'required|numeric',
        //     'expiry_date' => 'required|date_format:m/y',
        //     'cvv' => 'required|numeric|digits_between:3,4'
        // ]);

        // if ($validator->fails()) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => $validator->errors()->first()
        //     ], 400);
        // }

        $user = Auth::user();
        $company_id = $user->company_id;
        $redirectUrl = env('HOME_PAGE');

        try {
            // Fetch the current subscription
            $licenseProduct = DB::table('cxs_licensed_products')
                ->where('user_id', $user->id)
                ->where('company_id', $company_id)
                ->first();
            if (!$licenseProduct) {
                return response()->json([
                    'success' => false,
                    'message' => "No licensed products found for the user.",
                ], 404);
            }

            $subscriptionId = $licenseProduct->subscription_id;
            $plan_code = $licenseProduct->plan_code;

            if (!$subscriptionId) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active subscription found'
                ], 400);
            }

            // Determine the redirect URL
            if ($user->company && $user->company->account_status === "Active") {
                // $redirect_url = env('UI_URL') . '/?hostedpage=true';
                $redirect_url = env('HOME_PAGE');
            }

            // $subscription = Subscription::where('user_id', $user->id)->first();

            $data = [
                'subscription_id' => $subscriptionId,
                'redirect_url' => $redirect_url
            ];
            // dd($data);
            // Prepare Zoho API request
            $zohoService = new ZohoService();
            $accessToken = $zohoService->refreshAccessToken();
            $subscriptionDetails = $zohoService->upgradeSubscription($accessToken, $data);
            // dd($subscriptionDetails);
            $resultArray = json_decode(json_encode($subscriptionDetails), true); // Convert to array
            if (isset($resultArray["code"]) && $resultArray["code"] == "0") {
                return response()->json([
                    'success' => true,
                    // 'user' => $user,
                    'hostedpage_url' => $subscriptionDetails['hostedpage']['url'],
                    'message' => 'Hosted page has been created successfully.'
                ]);

            } else {
                $responseData = json_decode($resultArray['original']['response'], true);

                // Extract the "message"
                $invalidCardMessage = $responseData['message'] ?? 'Message not found';
                return response()->json([
                    'error' => 'Failed to create Hosted page',
                    'message' => $invalidCardMessage
                ], 400);
            }

        } catch (\Exception $e) {
            \Log::error('Subscription Upgrade Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred'
            ], 500);
        }
    }
    public function updateCardDetails(Request $request)
    {

        $email = $request->input('email');
        $user = CxsUser::where('email', $email)->first();

        $company_id = $user->company_id;
        $redirectUrl = env('HOME_PAGE');

        try {
            // Fetch the current subscription
            $licenseProduct = DB::table('cxs_licensed_products')
                ->where('user_id', $user->id)
                ->where('company_id', $company_id)
                ->first();
            if (!$licenseProduct) {
                return response()->json([
                    'success' => false,
                    'message' => "No licensed products found for the user.",
                ], 404);
            }

            $subscriptionId = $licenseProduct->subscription_id;
            $plan_code = $licenseProduct->plan_code;

            if (!$subscriptionId) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active subscription found'
                ], 400);
            }

            // Determine the redirect URL
            if ($user->company && $user->company->account_status === "Active") {
                // $redirect_url = env('UI_URL') . '/?hostedpage=true';
                $redirect_url = env('LOGIN_PAGE');
            }
            $data = [
                'subscription_id' => $subscriptionId,
                'plan' =>[
                    "plan_code" => $plan_code,
                    'billing_cycles' => -1
                ],
                'redirect_url' => $redirect_url
            ];
            // dd($data);
            // Prepare Zoho API request
            $zohoService = new ZohoService();
            $accessToken = $zohoService->refreshAccessToken();
            $subscriptionDetails = $zohoService->upgradeSubscription($accessToken, $data);
            // dd($subscriptionDetails);
            $resultArray = json_decode(json_encode($subscriptionDetails), true); // Convert to array
            if (isset($resultArray["code"]) && $resultArray["code"] == "0") {
                return response()->json([
                    'success' => true,
                    // 'user' => $user,
                    'hostedpage_url' => $subscriptionDetails['hostedpage']['url'],
                    'message' => 'Hosted page has been created successfully.'
                ]);

            } else {
                $responseData = json_decode($resultArray['original']['response'], true);

                // Extract the "message"
                $invalidCardMessage = $responseData['message'] ?? 'Message not found';
                return response()->json([
                    'error' => 'Failed to create Hosted page',
                    'message' => $invalidCardMessage
                ], 400);
            }
        } catch (\Exception $e) {
            \Log::error('Subscription Upgrade Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred'
            ], 500);
        }
    }

    public function reactivateSubscription(Request $request)
    {

        $email = $request->input('email');
        $user = CxsUser::where('email', $email)->first();

        $company_id = $user->company_id;
        $redirectUrl = env('HOME_PAGE');

        try {
            // Fetch the current subscription
            $licenseProduct = DB::table('cxs_licensed_products')
                ->where('user_id', $user->id)
                ->where('company_id', $company_id)
                ->first();
            if (!$licenseProduct) {
                return response()->json([
                    'success' => false,
                    'message' => "No licensed products found for the user.",
                ], 404);
            }

            $subscriptionId = $licenseProduct->subscription_id;
            $plan_code = $licenseProduct->plan_code;

            if (!$subscriptionId) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active subscription found'
                ], 400);
            }

            // Determine the redirect URL
            if ($user->company && $user->company->account_status === "Active") {
                // $redirect_url = env('UI_URL') . '/?hostedpage=true';
                $redirect_url = env('HOME_PAGE');
            }

            // Prepare Zoho API request
            $zohoService = new ZohoService();
            $accessToken = $zohoService->refreshAccessToken();
            
            $activatedata = [
                'reactivate_from' => "now",
                'billing_cycle' => -1
            ];
            $data = [
                'subscription_id' => $subscriptionId,
                'plan' =>[
                    "plan_code" => $plan_code,
                    'billing_cycles' => -1
                ],
                'redirect_url' => $redirect_url
            ];

            $reactiveSubscription = $zohoService->reactiveSubscription($accessToken, $subscriptionId, $activatedata);

            // $subscriptionDetails = $zohoService->upgradeSubscription($accessToken, $data);
            // dd($reactiveSubscription);
            $resultArray = json_decode(json_encode($reactiveSubscription), true); // Convert to array
            if (isset($resultArray["code"]) && $resultArray["code"] == "0") {
                // $data = [
                //     'subscription_id' => $subscriptionId,
                //     'redirect_url' => $redirect_url
                // ];
                return response()->json([
                    'success' => true,
                    // 'user' => $user,
                    // 'hostedpage_url' => $subscriptionDetails['hostedpage']['url'],
                    'message' => 'Subscription reactivated.'
                ]);
                // $subscriptionDetails = $zohoService->updateCardDetails($accessToken, $data);
                // $resultArray = json_decode(json_encode($subscriptionDetails), true); // Convert to array
                // if (isset($resultArray["code"]) && $resultArray["code"] == "0") {
                //     return response()->json([
                //         'success' => true,
                //         // 'user' => $user,
                //         'hostedpage_url' => $subscriptionDetails['hostedpage']['url'],
                //         'message' => 'Hosted page has been created successfully.'
                //     ]);
                // } else {
                //     $responseData = json_decode($resultArray['original']['response'], true);

                //     // Extract the "message"
                //     $invalidCardMessage = $responseData['message'] ?? 'Message not found';
                //     return response()->json([
                //         'error' => 'Failed to create Hosted page',
                //         'message' => $invalidCardMessage
                //     ], 400);
                // }

            } else {
                $responseData = json_decode($resultArray['original']['response'], true);
                // Extract the "message"
                $invalidCardMessage = $responseData['message'] ?? 'Message not found';
                return response()->json([
                    'error' => 'Failed to reactive Subscription',
                    'message' => $invalidCardMessage
                ], 400);
            }
        } catch (\Exception $e) {
            \Log::error('Subscription Reactive Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred'
            ], 500);
        }
    }

    public function fetchHostedPageDetails($id)
    {
        try {
            $user = Auth::user();
            $company_id = $user->company_id;
            // Prepare Zoho API request
            $zohoService = new ZohoService();
            $accessToken = $zohoService->refreshAccessToken();
            $hostedPageDetails = $zohoService->getHostedPageDetails($accessToken, $id);
            if ($hostedPageDetails['code'] === 0) {
                // // Update user and subscription details
                // $user->is_try_buy = "Buy";
                // $user->user_type = "Buy";
                // $user->save();
                // DB::table('cxs_licensed_products')
                // // ->where('user_id', $user->id)
                // ->where('company_id', $company_id)
                // ->update([
                //     "trial_ends_at" => "",
                //     "plan_name" => $hostedPageDetails["data"]["subscription"]["plan"]["name"],
                //     "plan_code" => $hostedPageDetails["data"]["subscription"]["plan"]["plan_code"],
                //     "hostedpage_id" => $hostedPageDetails["hostedpage_id"],
                //     "account_status" => "active",
                //     "zoho_subscription_status" => "live",
                //     "trial_remaining_days" => ""
                // ]);

                return response()->json([
                    'success' => true,
                    // 'user' => $user,
                    'hostedpage_details' => $hostedPageDetails,
                    'message' => 'Your trial period ends on ' . $hostedPageDetails["data"]["subscription"]["trial_ends_at"] . ' after which your card will be charged. However, you will not be charged if you cancel before the trial period ends.'
                ]);
            } else {
                return response()->json(['error' => 'Failed to fetch hosted page details.'], 400);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function updateSubscriptionCard(Request $request)
    {
        $succ = 0;
        $msg = "An unexpected error occurred.";
        $redirect_url = env('HOME_PAGE');

        try {
            // Get the logged-in user
            $user = auth()->user();
            // $company_id = $user->company_id;
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => "User not logged in.",
                ], 401);
            }

            // Fetch user details and licensed products
            $user = CxsUser::with('company')->find($user->id);
            $company_id = Auth::user()->company_id;
            $row = DB::table('cxs_licensed_products')
                // ->where('user_id', $user->id)
                ->where('company_id', $company_id)
                ->first();
            $customer_card_id = DB::table('cxs_licensed_products')
                ->where('company_id', $company_id)
                ->value('card_id');

            if (!$row) {
                return response()->json([
                    'success' => false,
                    'message' => "No licensed products found for the user.",
                ], 404);
            }

            $subscriptionId = $row->subscription_id;
            if (!$subscriptionId) {
                return response()->json([
                    'success' => false,
                    'message' => "No subscription ID associated with the user.",
                ], 400);
            }

            // Determine the redirect URL
            if ($user->company && $user->company->account_status === "Active") {
                $redirect_url = env('HOME_PAGE') . '/?bnl=true';
            }

            // Prepare the payload
            $data = [
                "subscription_id" => $subscriptionId,
                "redirect_url" => $redirect_url,
            ];

            // Use Zoho Service to update card details
            $zohoService = new ZohoService();
            $accessToken = $zohoService->refreshAccessToken();
            $result = $zohoService->updateCardDetails($accessToken, $data);
            $resultArray = json_decode(json_encode($result), true);

            // Handle the Zoho API response
            if (isset($resultArray['code']) && $resultArray['code'] == "0") {
                $succ = 1;
                $msg = "Card Details has been updating successfully.";
                $redirect_url = $resultArray['hostedpage']['url'] ?? $redirect_url;
            } else {
                $msg = $resultArray['message'] ?? "Failed to update the card. Please try again.";
            }
        } catch (\Exception $e) {
            // Log the exception for debugging
            \Log::error('Error updating card details: ' . $e->getMessage());

            // Return a user-friendly error message
            return response()->json([
                'success' => false,
                'message' => "An error occurred while updating card details. Please try again later.",
            ], 500);
        }

        // Return the response
        return response()->json([
            'success' => $succ === 1,
            'message' => $msg,
            'redirect_url' => $redirect_url,
        ]);
    }



}