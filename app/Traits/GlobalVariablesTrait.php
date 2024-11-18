<?php

namespace App\Traits;

trait GlobalVariablesTrait
{
    // Define the global array or other variables
    protected $default_cxs_role_arr = [
                        "Process Owner",
						"Requirement Author",
						"Functional Administrator",
						"End User",
						"LOB Manager",
						"Support & Assistance",
						"Project Sponsor",
						"Solution Architect",
						"Programmer",
						"Analyst",
						"Tester",
						"Project Manager"];
    protected $default_cxs_functional_area_arr = ["Human Resource",
						"Information Technology",
						"Payroll & Administration",
						"Manufacturing",
						"Processing Plants",
						"Shipping & Logistics",
						"Project Sponsor",];

    protected $default_cxs_requirement_type_arr = [
                        "New Requirement - Does not exist today",
						"Change in existing Process",
						"Replacing the existing application",
						"Extension of the current functionality",];

    protected $default_cxs_expenditure_type_category_arr = [
                        "Administrative",
						"Clerical",
						"Other Labor",
						"Overtime",
						"Professional",
						"Air Travel",
						"Automobile Rental",
						"Entertainment",
						"Meals",
						"Other Expenses",
						"Personal Auto Use",
						"Computer Services",
						"Field Equipment",
						"Other Asset",
						"Vehicle",
						"Construction",
						"Consulting",
						"Other Invoice",
						"Supplies",
						"Misc Travel Expenses",
						"Lodging",
						"Material",
						"Rent",];
    protected $default_cxs_document_type_arr =[						
                        "Project Charter",
						"Requirement Document",
						"Agreements",
						"Testing/QA Document",
						"Technical Reference",
						"Source Codes",
						"Implementation",
						"End User Training",
						"Architecture / Process",
						"Lessons Learned",
						"Change Requests",
						"Stake Holder Regis",
						"Meeting Minutes",
						"Miscellaneous",];
    protected $default_cxs_business_value_arr = [
                        "Revenue Recognition",
						"Process Improvement - Productivity",
						"Cost Cutting",
						"Automation",
						"Integration",
						"Regulatory Change",
						"Security",
						"Accurate Reporting",
						"Data Correctness",
						"Upgrade from Old Technology & Tools",];

    // Define any methods related to global variables if needed
    public function getCxsRoleArray()
    {
        return $this->default_cxs_role_arr;
    }

    public function getCxsFunctionalAreaArray()
    {
        return $this->default_cxs_functional_area_arr;
    }
    public function getCxsExpenditureTypeCategoryArray()
    {
        return $this->default_cxs_expenditure_type_category_arr;
    }
    public function getCxsRequirementTypeArray()
    {
        return $this->default_cxs_requirement_type_arr;
    }
    public function getCxsDocumentTypeArray()
    {
        return $this->default_cxs_document_type_arr;
    }
    public function getCxsBusinessValueArray()
    {
        return $this->default_cxs_business_value_arr;
    }
}
