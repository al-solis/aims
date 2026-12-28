<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Current Software Version
    |--------------------------------------------------------------------------
    */

    'current' => [
        'number' => '1.3.2',
        'release_date' => '2026-12-28',
        'release_name' => 'MMR and supplies module update',
        'changes' => [
            'Add MMR, ammunition category, modify supplies issuance which reflect the supplies available balance, load 
            firearms assigned to employee when selected ammo supplies and provision to return issued supplies'
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Software Version History
    |--------------------------------------------------------------------------
    */

    'history' => [

        [
            'version' => '1.0.0',
            'release_date' => '2026-02-02',
            'type' => 'Major',
            'title' => 'Initial Production Release',
            'changes' => [
                'Initial release of AIMS.'
            ],
        ],
        [
            'version' => '1.1.0',
            'release_date' => '2026-06-05',
            'type' => 'Minor',
            'title' => 'Product update',
            'changes' => [
                'Add budget request module, clearance routing, 
                budget routing, and reports. '
            ],
        ],
        [
            'version' => '1.2.0',
            'release_date' => '2026-10-19',
            'type' => 'Minor',
            'title' => 'Product update',
            'changes' => [
                'Add user role and permission, reports and new 
                theme.'
            ],
        ],
        [
            'version' => '1.3.0',
            'release_date' => '2026-12-07',
            'type' => 'Minor',
            'title' => 'Product update',
            'changes' => [
                'Add company setup, number/ form series, employee 
                status, positions and operational reports.'
            ],
        ],
        [
            'version' => '1.3.1',
            'release_date' => '2026-12-26',
            'release_name' => 'Bug fix and enhancement',
            'changes' => [
                'Validation of code, name and status in all setup, and change filter bar.'
            ],
        ]

        // Add future releases above this comment.
        // Example:
        // [
        //     'version' => '1.0.1',
        //     'release_date' => '2027-01-15',
        //     'type' => 'Patch',
        //     'title' => 'Maintenance Update',
        //     'changes' => [
        //         'Fixed employee record validation.',
        //         'Improved system performance.',
        //     ],
        // ],

    ],

];