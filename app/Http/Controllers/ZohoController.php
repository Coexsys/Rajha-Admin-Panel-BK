<?php

namespace App\Http\Controllers;

use App\Services\ZohoService;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Session;


use Illuminate\Http\Request;

class ZohoController extends Controller
{
    protected $zohoService;
    protected $client;


    public function __construct(ZohoService $zohoService)
    {
        $this->zohoService = $zohoService;
    }
    public function getAccessToken(){
        $accessToken = $this->zohoService->refreshAccessToken();
        Session::put('accessToken', $accessToken);
        dd($accessToken);
        return view('zoho-plans', compact('plans'));

    }

    public function showPlans()
    {
        $accessToken = $this->zohoService->refreshAccessToken();
        // $accessToken = Session::get('token');
        // $token = "Bearer $accessToken";
        // $this->client = new Client([
        //     'base_uri' => 'https://www.zohoapis.com/billing/v1/',
        //     'headers' => [
        //         'Authorization' => $token,
        //         // 'Content-Type'  => 'application/json',
        //         'Accept'        => 'application/json',
        //         'X-com-zoho-subscriptions-organizationid' => '861764384'
        //     ],
        //     'verify' => false, // Disable SSL verification
        // ]);
        // $response = $this->client->get('plans');
        // $plans = json_decode($response->getBody(), true);
        $plans = $this->zohoService->getPlans($accessToken);
        // Filter active plans (assuming active plans have a status field)
        $activePlans = array_filter($plans['plans'], function ($plan) {
            return $plan['status'] === 'active'; // Adjust based on actual response
        });
        return $activePlans;
        // return view('zoho-plans', compact('plans'));
    }

    
    public function showSubscriptions()
    {
        $accessToken = $this->zohoService->refreshAccessToken();
        $subscriptions = $this->zohoService->getSubscriptions($accessToken);
        return $subscriptions;
    }
}
