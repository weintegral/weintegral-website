<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Permission keys checked by code
    |--------------------------------------------------------------------------
    |
    | Every Permission key that code checks (with `can:<key>`, @can, a policy
    | or $user->can()). Add a key here when you protect a feature with it.
    | The Platform Admin dashboard marks a Permission whose key is listed as "in use"
    | and refuses to delete it. Creating a Permission doesn't require its key
    | to be listed.
    |
    */

    'in_use' => [
        'workbook.manage',
        'workbook.delete',
        'workbook.view_revenue',
        'workbook.view_own',
    ],

];
