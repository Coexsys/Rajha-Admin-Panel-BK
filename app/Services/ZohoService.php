<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Session;
use Log;
class ZohoService
{
    protected $client;
    protected $accessToken;

    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => 'https://www.zohoapis.com/billing/v1/',
            'verify' => false, // Disable SSL verification
        ]);
    }
    public function refreshAccessToken()
    {
        try {
            $response = $this->client->post('https://accounts.zoho.com/oauth/v2/token', [
                'form_params' => [
                    'refresh_token' => env('ZOHO_REFRESH_TOKEN'),
                    'client_id' => env('ZOHO_CLIENT_ID'),
                    'client_secret' => env('ZOHO_CLIENT_SECRET'),
                    'grant_type' => 'refresh_token',
                ]
            ]);
            $data = json_decode($response->getBody()->getContents(), true);
            $this->accessToken = $data['access_token'];

            // Save new access token to .env or any secure storage
            // Optionally, you can store it in the database or cache
            return $this->accessToken;
        } catch (RequestException $e) {
            // Handle error
            return ['error' => $e->getMessage()];
        }
    }
    // Get list of plans
    public function getPlans($accessToken)
    {
        $token = "Bearer  $accessToken";
        try {
            $response = $this->client->get('plans',[ 
                'headers' => [
                    'Authorization' => $token,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                    'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
                ],
            ]);
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            return null;
        }
    }

    // Get list of subscriptions
    public function getSubscriptions($accessToken)
    {
        $token = "Bearer  $accessToken";
        try {
            $response = $this->client->get('subscriptions',[ 
                'headers' => [
                    'Authorization' => $token,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                    'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
                ],
            ]);
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            return null;
        }
    }
    // Get list of subscriptions
    public function getSelectedSubscriptions($accessToken, $url)
    {
        $token = "Bearer  $accessToken";
        try {
            $response = $this->client->get($url,[ 
                'headers' => [
                    'Authorization' => $token,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                    'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
                ],
            ]);
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            return null;
        }
    }

    public function createSubscription($accessToken, $data)
    {
        $token = "Bearer  $accessToken";
        // Endpoint to create a subscription
        try {
            $response = $this->client->post('subscriptions',[
                'json' => $data,
                'headers' => [
                    'Authorization' => $token,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                    'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
                ],
            ]);
            return json_decode($response->getBody(), true);
        } catch (RequestException $e) {
            // Handle the error
            return response()->json([
                'error' => 'Unable to create subscription',
                'message' => $e->getMessage(),
                'code' =>  $e->getCode(),
                'response' => $e->hasResponse() ? (string) $e->getResponse()->getBody() : null
            ], $e->getCode());
        }
    }

    public function upgradeSubscription($accessToken, $data)
    {
        $token = "Bearer  $accessToken";
        // Endpoint to create a subscription
        try {
            $response = $this->client->post('hostedpages/updatesubscription',[
                'json' => $data,
                'headers' => [
                    'Authorization' => $token,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                    'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
                ],
            ]);
            return json_decode($response->getBody(), true);
        } catch (RequestException $e) {
            Log::error('Failed to generate hosted page'.$e->getMessage());
            // Handle the error
            return response()->json([
                'error' => 'Failed to generate hosted page',
                'message' => $e->getMessage(),
                'code' =>  $e->getCode(),
                'response' => $e->hasResponse() ? (string) $e->getResponse()->getBody() : null
            ], $e->getCode());
        }
    }
    public function getHostedPageDetails($accessToken, $id)
    {
        $token = "Bearer  $accessToken";
        try {
            $response = $this->client->get("hostedpages/{$id}",[ 
                'headers' => [
                    'Authorization' => $token,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                    'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
                ],
            ]);
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            return null;
        }
    }

    // Get card details
    public function getCardDetails($accessToken, $company_id, $card_id)
    {
        $token = "Bearer  $accessToken";
        try {
            $response = $this->client->get("customers/{$company_id}/cards/{$card_id}",[
                'headers' => [
                        'Authorization' => $token,
                        'Content-Type'  => 'application/json',
                        'Accept'        => 'application/json',
                        'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
                    ],
            ]);
        return json_decode($response->getBody(), true);
        } catch (RequestException $e) {
            // Handle the error
            return response()->json([
                'error' => 'Unable to create subscription',
                'message' => $e->getMessage(),
                'response' => $e->hasResponse() ? (string) $e->getResponse()->getBody() : null
            ], $e->getCode());
        }
    }

      // Get card details
      public function updateCardDetails($accessToken, $data)
      {
          $token = "Bearer  $accessToken";
          try {
            Log::info('Zoho Card Update Attempt', [
                'subscription_id' => $data,
                'access_token' => substr($accessToken, 0, 10) . '...' // Partially mask token
            ]);
              $response = $this->client->post("hostedpages/updatecard",[
                'json' => $data,
                  'headers' => [
                          'Authorization' => $token,
                          'Content-Type'  => 'application/json',
                          'Accept'        => 'application/json',
                          'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
                      ],
              ]);
          return json_decode($response->getBody(), true);
          } catch (RequestException $e) {
            // Comprehensive error logging
            Log::error('Zoho Card Update Failed', [
                'error_message' => $e->getMessage(),
                'response_body' => $e->hasResponse() ? (string) $e->getResponse()->getBody() : null,
                'status_code' => $e->hasResponse() ? $e->getResponse()->getStatusCode() : 'No response',
                'request_data' => $data
            ]);

              // Handle the error
              return response()->json([
                  'error' => 'Unable to update card details in subscription',
                  'message' => $e->getMessage(),
                  'response' => $e->hasResponse() ? (string) $e->getResponse()->getBody() : null
              ], $e->getCode());
          }
      }

    // Get live subscriptions
    public function getLiveSubscriptions($accessToken, $company_id)
    {
        $token = "Bearer  $accessToken";
        try {
            $response = $this->client->get("subscriptions/?customer_id={$company_id}&filter_by=SubscriptionStatus.LIVE",[
                'headers' => [
                        'Authorization' => $token,
                        'Content-Type'  => 'application/json',
                        'Accept'        => 'application/json',
                        'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
                    ],
                ]);
            return json_decode($response->getBody());
        } catch (RequestException $e) {
            // Handle the error
            return response()->json([
                'error' => 'Unable to create subscription',
                'message' => $e->getMessage(),
                'response' => $e->hasResponse() ? (string) $e->getResponse()->getBody() : null
            ], $e->getCode());
        }
    }
    public function getInvoice($accessToken, $invoice_id)
    {
        $token = "Bearer  $accessToken";
        try {
            $response = $this->client->get("invoices/$invoice_id",[ 
                'headers' => [
                    'Authorization' => $token,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                    'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
                ],
            ]);
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            return null;
        }
    }

    public function cancelSubscription($accessToken, $subscription_id)
    {
        $token = "Bearer  $accessToken";  
        try {
            $response = $this->client->post("subscriptions/{$subscription_id}/cancel",[ 
                'headers' => [
                    'Authorization' => $token,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                    'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
                ],
            ]);
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            return null;
        }
    }
    public function processZohoSubscription($accessToken, $actionType, $subData)
    {
        $token = "Bearer $accessToken";
        $headers = [
           'Authorization' => $token,
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
            'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
        ];

        if ($actionType === "update") {
            $data = [
                // "card_id" => $subData['card_id'],
                "plan" => [
                    "plan_code" => $subData['plan_code'],
                    "quantity" => $subData['qty'],
                    "exclude_trial" => true,
                ],
                "auto_collect" => false,
            ];
            try {
                $response = $this->client->put("subscriptions/{$subData['subscription_id']}",[
                    'json' => $data,
                    'headers' => $headers
                    ]);
                return json_decode($response->getBody());
            } catch (RequestException $e) {
                // Handle the error
                return response()->json([
                    'error' => 'Unable to update subscription',
                    'message' => $e->getMessage(),
                    'response' => $e->hasResponse() ? (string) $e->getResponse()->getBody() : null
                ], $e->getCode());
            }

        } else {
            $data = [
                "customer_id" => $subData['customer_id'],
                "plan" => [
                    "plan_code" => $subData['plan_code'],
                    "quantity" => $subData['qty'],
                    "exclude_trial" => true,
                ],
                // "card_id" =>,
                "auto_collect" => false,
            ];
            try {
                $response = $this->client->post("subscriptions",[
                    'json' => $data,
                    'headers' => $headers
                    ]);
                return json_decode($response->getBody());
            } catch (RequestException $e) {
                // Handle the error
                return response()->json([
                    'error' => 'Unable to update subscription',
                    'message' => $e->getMessage(),
                    'response' => $e->hasResponse() ? (string) $e->getResponse()->getBody() : null
                ], $e->getCode());
            }

        }

    }

    // public function UpdateCardForSubscription($accessToken, $subscriptionId, $redirectUrl)
    // {
    //     $token = "Bearer $accessToken";
    //     $headers = [
    //        'Authorization' => $token,
    //         'Content-Type'  => 'application/json',
    //         'Accept'        => 'application/json',
    //         'X-com-zoho-subscriptions-organizationid' => env('ZOHO_ORGANIZATION_ID')
    //     ];
    //     $data = [
    //         "subscription_id" => $subscriptionId,
    //         "auto_collect" => false,
    //         "redirect_url" => $redirectUrl,
    //             "payment_gateways"=> [
    //                 {
    //                     "payment_gateway": "payflow_pro"
    //                 }
    //             ]
    //     ];
    //     try {
    //         $response = $this->client->post("hostedpages/updatecard",[
    //             'json' => $data,
    //             'headers' => $headers
    //             ]);
    //         return json_decode($response->getBody());
    //     } catch (RequestException $e) {
    //         // Handle the error
    //         return response()->json([
    //             'error' => 'Unable to update subscription',
    //             'message' => $e->getMessage(),
    //             'response' => $e->hasResponse() ? (string) $e->getResponse()->getBody() : null
    //         ], $e->getCode());
    //     }
    //     // try {
    //     //     $response =  $this->client->post('hostedpages/updatecard', [
    //     //             'subscription_id' => $subscriptionId,
    //     //             'redirect_url' => $redirectUrl
    //     //         ]);

    //     //     // Log the response for debugging
    //     //     Log::debug('Zoho API Response:', [
    //     //         'status' => $response->status(),
    //     //         'body' => $response->json()
    //     //     ]);

    //     //     if (!$response->successful()) {
    //     //         throw new Exception('Zoho API request failed: ' . $response->body());
    //     //     }

    //     //     $result = $response->json();

    //     //     // Check if the response has the expected structure
    //     //     if (!isset($result['hostedpage'])) {
    //     //         throw new Exception('Invalid response format from Zoho API');
    //     //     }

    //     //     return [
    //     //         'success' => true,
    //     //         'data' => $result['hostedpage'],
    //     //         'message' => 'Hosted page created successfully'
    //     //     ];

    //     // } catch (Exception $e) {
    //     //     Log::error('Zoho Card Update Error:', [
    //     //         'error' => $e->getMessage(),
    //     //         'subscription_id' => $subscriptionId
    //     //     ]);

    //     //     return [
    //     //         'success' => false,
    //     //         'message' => $e->getMessage(),
    //     //         'data' => null
    //     //     ];
    //     // }
    // }




}
