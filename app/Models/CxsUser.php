<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
// use Laravel\Passport\HasApiTokens;
use Tymon\JWTAuth\Contracts\JWTSubject;

use Carbon\Carbon;
use App\Models\Company;
class CxsUser extends Authenticatable implements JWTSubject {
    use Notifiable;

    // Specify the custom table
    protected $table = 'cxs_user';
    protected $primaryKey = 'id';
    protected $guarded = ['id'];
    public $timestamps = false;
    
    protected $appends = ['created_with_timezone', 'last_update_with_timezone'];


    // Define fillable fields
    protected $fillable = ['full_name','email','password','company_name','company_id','mfa_flag','message_center_flag','announcement_flag','user_timezone','attendance_type','is_try_buy', 'user_plan', 'login_source','force_reset_flag', 'user_status', 'user_role', 'user_type', 'image_name','company_id', 'created_by', 'last_updated_by', 'creation_date', 'last_update_date', 'created_timezone', 'updated_timezone', 'zoho_email'];

    // Hide attributes like password from arrays
    protected $hidden = ['password'];
        /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key-value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }



     // Accessor for created_at to format it as desired
     public function getCreatedWithTimezoneAttribute()
     {
         // Get the creation_date attribute and format it
         $createdAt = Carbon::parse($this->creation_date)->format('D M d Y H:i:s');
          // Get the created_timezone attribute and format it
          $createdTimeZone = $this->created_timezone;

         return "{$createdAt} {$createdTimeZone}";

     }
     
     // Accessor for last_update_date to format it as desired
     public function getLastUpdateWithTimezoneAttribute()
     {
        //  Get the last_update_date attribute and format it
         $updateAt = Carbon::parse($this->last_update_date)->format('D M d Y H:i:s');
          // Get the updated_timezone attribute and format it
          $updateTimeZone = $this->created_timezone;
         return "{$updateAt} {$updateTimeZone}";
     }

     public function company()
    {
        return $this->belongsTo(Company::class);
    }

       
}
