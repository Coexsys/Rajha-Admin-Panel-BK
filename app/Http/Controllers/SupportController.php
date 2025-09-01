<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\BaseController as BaseController;
use App\Models\Support;
use Validator;
use App\Http\Resources\UsersResource;
use Illuminate\Http\JsonResponse;
use App\Models\CxsUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;  // Import the Mail facade
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Mail\TechSupportMail;
use Auth;
use Illuminate\Support\Facades\Cookie;
use Storage;
use Log;

class SupportController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $supports = Support::select('message_id', 'subject', 'message', 'ticket_status', 'created_by', 'last_updated_by', 'creation_date', 'last_update_date', 'created_timezone', 'updated_timezone')
        ->where('company_id', Auth::user()->company_id)
        ->orderBy('message_id', 'DESC')   
        ->get();
        return $supports;
    }
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function save(Request $request): JsonResponse
    {
        $input = $request->all();

        $validator = Validator::make($input, [
            'subject' => 'required',
            'message' => 'required'

        ]);
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone

        $currTz = date_default_timezone_get();
        $current_date = Carbon::now($currentTimezone);
        $current_date_time = $current_date->toDateTimeString();
        $input['subject'] = $request->subject;
        $input['message'] = $request->message;
        $input['company_id'] = Auth::user()->company_id;
        $input['created_by'] = Auth::user()->email;
        $input['last_updated_by'] = Auth::user()->email;
        $input['creation_date'] = $current_date_time;
        $input['created_timezone'] = $currTz;

        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors());
        }

        $tech_support = Support::create($input);
        try {
            Mail::to('service@coexsys.com')
                ->cc(Auth::user()->user_email)
                ->send(new TechSupportMail(Auth::user()->full_name, $input['message'], $input['subject']));
            return response()->json(['record' => $tech_support,'message' => 'Email Sent successfully.']);
        } catch (\Exception $e) {
            Log::error('Mail sending failed: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }

    }

}
