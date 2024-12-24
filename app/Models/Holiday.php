<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;


class Holiday extends Model
{
    use HasFactory;
    
    protected $table = 'cxs_holiday';
    protected $primaryKey = 'holiday_id';
    public $timestamps = false;
    protected $guarded = ['holiday_id'];
    protected $fillable = ['holiday_date','holiday_name','holiday_year', 'company_id', 'created_by', 'last_updated_by', 'creation_date', 'last_update_date', 'created_timezone', 'updated_timezone'];
    protected $appends = ['created_with_timezone', 'last_update_with_timezone'];
    // Cast the holiday_date to a specific format when accessing it
    protected $casts = [
        'holiday_date' => 'date:Y-m-d',  // This will format the date as YYYY-MM-DD
    ];

    // Optional: If you need to modify the date when saving to database
    public function setHolidayDateAttribute($value)
    {
        $this->attributes['holiday_date'] = Carbon::parse($value)->format('Y-m-d');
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

}
