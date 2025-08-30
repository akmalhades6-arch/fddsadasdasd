<?php
include 'config.php';

// ======= MOCK DATA =======
$rewards = [];
for ($day=1; $day<=30; $day++) {
    $rewards[] = [
        'day' => $day,
        'item_name' => "Reward $day",
        'item_type' => ($day % 3 == 0) ? 'cash' : 'points',
        'reward_value' => rand(50,200),
        'icon' => ($day % 3 == 0) ? '💰' : '⭐',
        'description' => "Description for day $day"
    ];
}

$response = [
    'success' => true,
    'name' => 'Season 1',
    'end_date' => date('Y-m-d', strtotime('+30 days')),
    'rewards' => $rewards
];

echo json_encode($response);
