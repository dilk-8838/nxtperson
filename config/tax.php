<?php

/*
|--------------------------------------------------------------------------
| GST classification (OD-FIN-006)
|--------------------------------------------------------------------------
|
| Rates are in basis points (500 = 5%). The category defaults below follow the
| published schedule effective 22 September 2025 (CGST Notification 9/2025 as
| amended). They are working defaults, not professional advice: production refuses
| taxable transactions until the Chartered Accountant's approval is recorded in
| TAX_RULES_APPROVED and TAX_RULES_APPROVAL_REFERENCE.
|
| A product that differs from its category (for example a notified bio-pesticide
| at 5%) gets its own HSN code and rate from the admin product form.
|
*/

return [
    'approved' => (bool) env('TAX_RULES_APPROVED', false),
    'approval_reference' => env('TAX_RULES_APPROVAL_REFERENCE'),

    'allowed_rates_bps' => [0, 500, 1800, 4000],

    'categories' => [
        'seeds' => ['hsn' => '1209', 'rate_bps' => 0],
        'fertilizers' => ['hsn' => '3105', 'rate_bps' => 500],
        'micronutrients' => ['hsn' => '3105', 'rate_bps' => 500],
        'crop-protection' => ['hsn' => '3808', 'rate_bps' => 1800],
        'irrigation-tools' => ['hsn' => '8424', 'rate_bps' => 500],
    ],
];
