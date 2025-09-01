<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\BaseController as BaseController;
use App\Models\Holiday;
use Validator;
use App\Http\Resources\UsersResource;
use Illuminate\Http\JsonResponse;
use App\Models\CxsUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;  // Import the Mail facade
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Mail\SendOtpMail;
use Auth;
use Illuminate\Support\Facades\Cookie;
use Storage;

class HolidaysController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index($year = null)
    {
        if ($year) {
            // Fetch data by ID
            $Holidays = Holiday::where('holiday_year', $year)->where('company_id', Auth::user()->company_id)
                ->orderBy('holiday_id', 'DESC')->get()->map(function ($holiday) {
                    return [
                        'holiday_id' => $holiday->holiday_id,
                        'holiday_date' => Carbon::parse($holiday->holiday_date)->format('Y-m-d'),
                        'holiday_name' => $holiday->holiday_name,
                        'holiday_year' => $holiday->holiday_year,
                        'creation_date' => $holiday->creation_date,
                        'created_by' => $holiday->created_by,
                        'last_updated_by' => $holiday->last_updated_by,
                        'last_update_date' => $holiday->last_update_date,
                        'created_timezone' => $holiday->created_timezone,
                        'updated_timezone' => $holiday->updated_timezone,
                    ];
                });

            if ($Holidays) {
                return $Holidays;
            } else {
                return response()->json(['message' => 'Data not found'], 404);
            }
        } else {
            // Fetch all data if no ID is provided
            $Holidays = Holiday::select('holiday_id', 'holiday_date', 'holiday_name', 'holiday_year', 'creation_date', 'created_by', 'last_updated_by', 'last_update_date', 'created_timezone', 'updated_timezone')
            ->where('company_id', Auth::user()->company_id)
                ->orderBy('holiday_id', 'DESC')->get();
            return $Holidays;
        }
    }
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function save(Request $request): JsonResponse
    {
        $user = Auth::user();
        $company_id = $user->company_id;
        $input = $request->all();

        $validator = Validator::make($input, [
            'holiday_date' => 'required',
            'holiday_name' => 'required',
            'holiday_year' => 'required'

        ]);
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone

        $currTz = date_default_timezone_get();
        $current_date = Carbon::now($currentTimezone);
        $current_date_time = $current_date->toDateTimeString();
        $request->holiday_date = date('Y-m-d H:i:s', strtotime($request->holiday_date));
        $input['holiday_date'] = $request->holiday_date;
        $input['holiday_name'] = $request->holiday_name;
        $input['holiday_year'] = $request->holiday_year;
        $input['company_id'] = $company_id;
        $input['created_by'] = Auth::user()->email;
        $input['last_updated_by'] = Auth::user()->email;
        $input['creation_date'] = $current_date_time;
        $input['created_timezone'] = $currTz;

        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors());
        }

        $holiday = Holiday::create($input);
        return response()->json(['message' => 'Holiday Added successfully.']);

    }
    public function update(Request $request, $id): JsonResponse
    {
        $input = $request->all();
        // $validator = Validator::make($input, [
        //     'holiday_date' => 'required',
        //     'holiday_name' => 'required',
        //     'holiday_year' => 'required'

        // ]);

        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        date_default_timezone_set($currentTimezone);  // Set PHP's default timezone

        $currTz = date_default_timezone_get();
        $current_date = Carbon::now($currentTimezone);
        $current_date_time = $current_date->toDateTimeString();

        $request->last_update_date = $this->formatDate($request->last_update_date);
        $request->holiday_date = date('Y-m-d H:i:s', strtotime($request->holiday_date));
        if (isset($request->holiday_date)) {
            $input['holiday_date'] = $request->holiday_date;
        }
        if (isset($request->holiday_name)) {
            $input['holiday_name'] = $request->holiday_name;
        }
        if (isset($request->holiday_year)) {
            $input['holiday_year'] = $request->holiday_year;
        }
        $input['last_updated_by'] = Auth::user()->email;
        $input['last_update_date'] = $current_date_time;
        $input['updated_timezone'] = $currTz;

        // if($validator->fails()){
        //     return $this->sendError('Validation Error.', $validator->errors());       
        // }

        $holiday = Holiday::where('holiday_id', $id)->update($input);
        return response()->json(['message' => 'Holiday updated successfully.']);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Holiday $holiday): JsonResponse
    {
        $holiday->delete();

        return $this->sendResponse([], 'Holiday deleted successfully.');
    }

    public function formatDate($date)
    {

        // Clean up the date string by removing the textual timezone part
        $cleanDateString = preg_replace('/\s*\(.*\)$/', '', $date);

        $date = Carbon::parse($cleanDateString);  // Parse the date
        $formattedDate = $date->format('Y-m-d H:i:s');  // Format the date
        return $formattedDate;
    }

}
