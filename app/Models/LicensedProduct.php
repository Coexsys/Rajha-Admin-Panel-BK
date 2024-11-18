<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LicensedProduct extends Model
{
    use HasFactory;

    protected $table = 'cxs_licensed_products';
    public $timestamps = false;


    protected $fillable = [
        'user_id',
        'company_id',
        'plan_code',
        'proudct_id',
        'product_name',
        'plan_name',
        'plan_code',
        'total_licenses',
        'licenses_available',
        'licenses_used',
        'subscription_id',
        'next_billing_at','invoice_type','trx_number','action_type','company_id',
        'created_by','last_udpated_by','creation_date', 'last_update_date', 'created_timezone', 'updated_timezone'
    ];
}
