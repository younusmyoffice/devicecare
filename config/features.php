<?php

return [
    'repairs' => (bool) env('FEATURE_REPAIRS', true),
    'amc' => (bool) env('FEATURE_AMC', true),
    'shop' => (bool) env('FEATURE_SHOP', false),
    'buyback' => (bool) env('FEATURE_BUYBACK', false),
    'scrap' => (bool) env('FEATURE_SCRAP', false),
    // Off = laptop and computer repair only: public copy stops advertising mobile and tablet repair.
    // Device categories themselves are data; create only laptop/computer categories while this is off.
    'mobile_repair' => (bool) env('FEATURE_MOBILE_REPAIR', true),
];
