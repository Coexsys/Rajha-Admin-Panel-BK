<?php

namespace App\Traits;

use Carbon\Carbon;
use DateTime;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

trait GlobalFunctionsTrait
{
    protected function insertCompanyDefaults($user, $currentTz)
    {
        $timestamp = Carbon::now(); // Current timestamp to set creation and update times
        $roles = $this->getCxsRoleArray();

        if (isset($roles) && count($roles) > 0) {
            $roleData = [];
            foreach ($roles as $role) {
                $roleData[] = [
                    'name' => $role,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_role')->insert($roleData); // Insert into cxs_role table
        }
        $functional_areas = $this->getCxsFunctionalAreaArray();
        if (isset($functional_areas) && count($functional_areas) > 0) {
            $functionalAreaData = [];
            foreach ($functional_areas as $functional_area) {
                $functionalAreaData[] = [
                    'name' => $functional_area,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_functional_area')->insert($functionalAreaData); // Insert into cxs_functional_area table
        }
        $requirement_types = $this->getCxsRequirementTypeArray();
        if (isset($requirement_types) && count($requirement_types) > 0) {
            $requirementTypeData = [];
            foreach ($requirement_types as $requirement_type) {
                $requirementTypeData[] = [
                    'name' => $requirement_type,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_requirement_type')->insert($requirementTypeData); // Insert into cxs_requirement_type table
        }
        $requirement_type_categories = $this->getCxsExpenditureTypeCategoryArray();
        if (isset($requirement_type_categories) && count($requirement_type_categories) > 0) {
            $expenditureTypeCategoryData = [];
            foreach ($requirement_type_categories as $expenditure_type_category) {
                $expenditureTypeCategoryData[] = [
                    'exp_type_category_name' => $expenditure_type_category,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_expenditure_type_category')->insert($expenditureTypeCategoryData); // Insert into cxs_expenditure_type_category table
        }
        $requirement_document_types = $this->getCxsDocumentTypeArray();
        if (isset($requirement_document_types) && count($requirement_document_types) > 0) {
            $documentTypeData = [];
            foreach ($requirement_document_types as $document_type) {
                $documentTypeData[] = [
                    'name' => $document_type,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_document_type')->insert($documentTypeData); // Insert into cxs_document_type table
        }
        $business_values = $this->getCxsBusinessValueArray();
        if (isset($business_values) && count($business_values) > 0) {
            $businessValueData = [];
            foreach ($business_values as $business_value) {
                $businessValueData[] = [
                    'name' => $business_value,
                    'company_id' => $user->company_id,
                    'created_by' => $user->created_by,
                    'last_udpated_by' => $user->last_updated_by,
                    'creation_date' => $timestamp,
                    'last_update_date' => $timestamp,
                    'created_timezone' => $currentTz,
                    'updated_timezone' => $currentTz,
                ];
            }
            DB::table('cxs_business_value')->insert($businessValueData); // Insert into cxs_business_value table
        }

    }

    protected function createLicense($ArrLicenseProduct, $userId)
    {
        $currentTimezone = 'America/Los_Angeles';  // Set the desired timezone
        // Using DateTime
         $date = new DateTime('now', new DateTimeZone($currentTimezone));
         $date = Carbon::now($currentTimezone);
         $currentTz = date_default_timezone_get();
        $insArr = [
            'attendance_flag' => 'N',
            'issue_tracking_flag' => $ArrLicenseProduct['issue_tracking_flag'] ?? 'N',
            'timekeeping_flag' => $ArrLicenseProduct['timekeeping_flag'] ?? 'N',
            'projects_flag' => $ArrLicenseProduct['projects_flag'] ?? 'Y',
            'expense_flag' => $ArrLicenseProduct['expense_flag'] ?? 'N',
            'invoicing_flag' => $ArrLicenseProduct['invoicing_flag'] ?? 'N',
            'subscription_id' => $ArrLicenseProduct['subscription_id'],
            'proudct_id' => $ArrLicenseProduct['product_id'],
            'product_name' => $ArrLicenseProduct['product_name'],
            'plan_name' => $ArrLicenseProduct["plan"]["name"],
            'plan_code' => $ArrLicenseProduct["plan"]["plan_code"],
            'customer_id' => $ArrLicenseProduct['customer_id'],
            'account_status' => "Active",
            'plan_price' => $ArrLicenseProduct["plan"]["price"],
            'interval_unit' => $ArrLicenseProduct['interval_unit'],
            'trial_ends_at' => $ArrLicenseProduct['trial_ends_at'],
            'trial_remaining_days' => $ArrLicenseProduct['trial_remaining_days'],
            'subscription_number' => $ArrLicenseProduct['subscription_number'],
            'zoho_subscription_status' => $ArrLicenseProduct['status'],
            'user_id' => $userId,
            'company_id' => $ArrLicenseProduct["customer_id"],
            'last_udpated_by' => $ArrLicenseProduct["customer"]["email"],
            'last_update_date' => $date,
            'updated_timezone' => $currentTz
        ];
        // Check if record exists
        $licensedProduct = DB::table('cxs_licensed_products')->select('*')->where('user_id', $userId)->first();
        if ($licensedProduct) {
            // Update the existing record
            DB::table('cxs_licensed_products')->where('user_id', $userId)->update([$insArr]);
        } else {
            // Insert new record
            $insArr['created_by'] =$ArrLicenseProduct["customer"]["email"];
            $insArr['creation_date'] = $date;
            $insArr['created_timezone'] = $currentTz;
            DB::table('cxs_licensed_products')->insert($insArr);
        }

        // Save Entry in Licensed Product Subscriptions Table
        DB::table('cxs_licensed_products_subscription')->insert([
            'user_id' => $userId,
            'plan_name' => $ArrLicenseProduct["plan"]["name"],
            'plan_code' => $ArrLicenseProduct['plan']['plan_code'],
            'company_id' => $ArrLicenseProduct['customer_id'],
            'created_by' => $ArrLicenseProduct["customer"]["email"],
            'creation_date' => $date,
            'created_timezone' => $currentTz,
            'last_udpated_by' => $ArrLicenseProduct["customer"]["email"],
            'last_update_date' => $date,
            'updated_timezone' => $currentTz
        ]);
    }
    
}