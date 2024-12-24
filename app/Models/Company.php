<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;


class Company extends Model
{
    use HasFactory;
    
    protected $table = 'cxs_company';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $fillable = ['company_name','company_logo','address_line1', 'address_line2','close_request_datetime', 'address_line3', 'state', 'county', 'zip','account_status', 'customer_portal_url', 'is_close_request','close_request_by_user_id','close_request_accept_by_admin','created_by','last_udpated_by','creation_date', 'last_update_date', 'created_timezone', 'updated_timezone'];
    protected $appends = ['created_with_timezone', 'last_update_with_timezone'];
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

}
