<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\CxsUser;
use App\Models\Company;
use Illuminate\Support\Facades\Session;
use App\Services\ZohoService;
use Carbon\Carbon;
use Auth;
use DB;
use Log;
use Illuminate\Support\Facades\Mail;  // Import the Mail facade
use App\Mail\FarewellMail;

class CompanyController extends Controller
{
    public function store(Request $request)
    {
        // Validate the file upload
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png|max:2048', // Max size is 2MB
        ]);

        // Store the file and get the path
        if ($request->hasFile('file')) {
            $user = auth()->user();
            $user = CxsUser::with('company')->find($user->id);
            $companyId = $user->company->id;
            $timestamp = now()->timestamp;
            $filename = $user->id . $companyId . $timestamp . '.' . $request->file('file')->getClientOriginalExtension();
            $path = $request->file('file')->storeAs('', $filename, 'public');   // 'uploads' is the directory in storage/app/public
            Company::where('id', $companyId)->update([
                'company_logo' => $path,
                'last_update_date' => Carbon::now(),
                'last_udpated_by' => $user->email,
                'updated_timezone' => Session::get('timezone', 'UTC'),
            ]);

            // Return a response with the file path
            return response()->json([
                'message' => 'File uploaded successfully',
                'path' => $path,
                'url' => Storage::url($path), // Get the URL if you want to display it later
            ], 201);
        }

        return response()->json(['message' => 'No file uploaded'], 400);
    }

    public function closeCompany(Request $request)
    {
        $user = Auth::user();
        // Verify company exists and has active admin users
        $activeAdmins = CxsUser::where('id', $user->id)
            ->where('user_status', 'Active')
            ->where('user_role', 'Admin')
            ->count();

        if ($activeAdmins == 0) {
            throw new \Exception('No active administrators found for this company');
        }
        DB::beginTransaction();
        try {

            $customer_id = DB::table('cxs_licensed_products')->where('company_id', $user->company_id)->value('company_id');
            if ($customer_id) {
                $zohoService = new ZohoService();
                $accessToken = $zohoService->refreshAccessToken();
                $subscriptions = $zohoService->getLiveSubscriptions($accessToken, $user->company_id);
                if (!$subscriptions || !isset($subscriptions['subscriptions'])) {
                    return response()->json([
                        'error' => 'Failed to fetch subscription data'
                    ], 400);
                }
                $cancelledSubscriptions = [];
                $failedSubscriptions = [];

                foreach ($subscriptions['subscriptions'] as $subscription) {
                    $result = $zohoService->cancelSubscription($accessToken, $subscription['subscription_id']);
                    if ($result) {
                        $cancelledSubscriptions[] = $subscription['subscription_id'];
                    } else {
                        $failedSubscriptions[] = $subscription['subscription_id'];
                    }
                }
                // Log results
                Log::info('Zoho Subscription Cancellation', [
                    'customer_id' => $customer_id,
                    'cancelled_subscriptions' => $cancelledSubscriptions,
                    'failed_subscriptions' => $failedSubscriptions
                ]);
            }

            DB::table('cxs_licensed_products')->where('company_id', $user->company_id)->delete();
            DB::table('cxs_licensed_products_subscription')->where('company_id', $user->company_id)->delete();
            DB::table('cxs_manage_licenses')->where('company_id', $user->company_id)->delete();
            $admins = CxsUser::where('company_id', $user->company_id)
                ->where('user_status', 'Active')
                ->where('user_role', 'Admin')
                ->get();

            foreach ($admins as $admin) {
                $userDetails = ["email" => $admin->email, "full_name" => $admin->full_name];
                $this->sendFarewellEmail($userDetails);
            }
            Company::where('id', $user->company_id)->delete();
            CxsUser::where('company_id', $user->company_id)
                ->update(['user_status' => 'Inactive']);
            auth()->logout();

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Company account closed successfully',
                'cancelled_subscriptions' => count($cancelledSubscriptions),
                'failed_subscriptions' => count($failedSubscriptions),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Company Closure Error', [
                'company_id' => $user->company_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error processing request: ' . $e->getMessage()
            ], 500);
        }


    }
    protected function sendFarewellEmail($userDetails)
    {
        try {
            Mail::to($userDetails['email'])
                ->cc('kaveri.nagunuri@coexsys.com')->send(new FarewellMail($userDetails));
            // Optionally, log success or perform other actions
            Log::info("Farewell email sent successfully to " . $userDetails['email']);
        } catch (\Exception $e) {
            // Handle the error, log it, or notify the admin
            Log::error("Failed to send OTP email to {$userDetails['email']}: " . $e->getMessage());
            // Optionally, provide feedback to the user or take alternate actions
            return response()->json([
                'success' => false,
                'message' => 'Unable to send Farewell email. Please try again later.',
            ], 500);
        }
    }

}
