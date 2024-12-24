<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\CxsUser;
use App\Models\Company;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;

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
            $filename = $user->id . $companyId .  $timestamp . '.' . $request->file('file')->getClientOriginalExtension();
            $path = $request->file('file')->storeAs('', $filename, 'public');   // 'uploads' is the directory in storage/app/public
            Company::where('id', $companyId)->update([
                'company_logo' =>$path,  
                'last_update_date' => Carbon::now(),
                'last_udpated_by' => $user->email,
                'updated_timezone' => Session::get('timezone', 'UTC'),]);

            // Return a response with the file path
            return response()->json([
                'message' => 'File uploaded successfully',
                'path' => $path,
                'url' => Storage::url($path), // Get the URL if you want to display it later
            ], 201);
        }

        return response()->json(['message' => 'No file uploaded'], 400);
    }

}
