<?php

return [
    'repairs' => (bool) env('FEATURE_REPAIRS', true),
    'amc' => (bool) env('FEATURE_AMC', true),
    'shop' => (bool) env('FEATURE_SHOP', false),
    'buyback' => (bool) env('FEATURE_BUYBACK', false),
    'scrap' => (bool) env('FEATURE_SCRAP', false),
];
