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
        $filePath = storage_path('app/zoho-plans.json');
        
        // Check if file exists and contains valid data
        if (file_exists($filePath)) {
            $fileContent = file_get_contents($filePath);
            $activePlans = json_decode($fileContent, true);
            
            // If file exists and has valid JSON data, return it
            if ($activePlans && !empty($activePlans)) {
                // return array_values($activePlans); //Production

                return  $activePlans;
            }
        }
        
        // If file doesn't exist or has invalid/empty data, fetch from Zoho
        $accessToken = $this->zohoService->refreshAccessToken();
        $plans = $this->zohoService->getPlans($accessToken);
        
        // Filter active plans (excluding PROMO plans)
        $activePlans = array_filter($plans['plans'], function ($plan) {
            return ($plan['status'] === 'active' && $plan['plan_code'] != "PROMO");
        });
        
        // Make sure storage directory exists
        $storageDir = storage_path('app');
        if (!file_exists($storageDir)) {
            mkdir($storageDir, 0755, true);
        }
        
        // Store active plans in JSON file
        $jsonData = json_encode($activePlans, JSON_PRETTY_PRINT);
        file_put_contents($filePath, $jsonData);
        
        return $activePlans;
    }

    public function getUpdatedPlans()
    {
        $filePath = storage_path('app/zoho-plans.json');
        
        // If file doesn't exist or has invalid/empty data, fetch from Zoho
        $accessToken = $this->zohoService->refreshAccessToken();
        $plans = $this->zohoService->getPlans($accessToken);
        
        // Filter active plans (excluding PROMO plans)
        $activePlans = array_filter($plans['plans'], function ($plan) {
            return ($plan['status'] === 'active' && $plan['plan_code'] != "PROMO");
        });
        
        // Make sure storage directory exists
        $storageDir = storage_path('app');
        if (!file_exists($storageDir)) {
            mkdir($storageDir, 0755, true);
        }
        
        // Store active plans in JSON file
        $jsonData = json_encode($activePlans, JSON_PRETTY_PRINT);
        file_put_contents($filePath, $jsonData);
        
        return $activePlans;
    }

    
    public function showSubscriptions()
    {
        $accessToken = $this->zohoService->refreshAccessToken();
        $subscriptions = $this->zohoService->getSubscriptions($accessToken);
        return $subscriptions;
    }
}
