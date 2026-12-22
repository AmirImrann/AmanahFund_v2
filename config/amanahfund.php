<?php

return [
    // Ban lengths (in days) the admin can choose for a suspicious proof photo.
    'suspension_days' => [3, 7, 10],

    // At this many offences, the admin is advised to deactivate permanently.
    'max_offences' => 3,

    // Highest operating cost (%) an organization can add to a donation.
    'max_operating_cost_rate' => 10,

    // Quick amounts (RM) for the optional tip to AmanahFund, and its limit.
    'support_tips' => [1, 2, 5],
    'max_support_tip' => 1000,

    // Website users are logged out after this many minutes of no activity.
    'idle_logout_minutes' => [
        'Admin' => 15,
        'default' => 30,
    ],
];