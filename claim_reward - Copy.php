<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set("Asia/Kuala_Lumpur");
include 'config.php';

// ===== GET POST DATA =====
$data = json_decode(file_get_contents('php://input'), true);
$UID = isset($data['UID']) ? (int)$data['UID'] : 0;
$CharCID = isset($data['CharCID']) ? (int)$data['CharCID'] : 0;

if ($UID <= 0 || $CharCID <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid request"]);
    exit;
}

// ===== PROGRESS FILE =====
$progressFile = __DIR__ . "/progress.json";
$progressData = file_exists($progressFile) ? json_decode(file_get_contents($progressFile), true) : [];

if (!isset($progressData[$UID])) {
    $progressData[$UID] = [
        "claimed_days" => [],
        "last_claim_date" => null,
        "progress_points" => 0,
        "season_reward_claimed" => false
    ];
}

$today = date("Y-m-d"); 
$claimedDays = $progressData[$UID]["claimed_days"];
$lastClaimDate = $progressData[$UID]["last_claim_date"];

// ===== CHECK LIMIT 1x PER DAY =====
if ($lastClaimDate === $today) {
    echo json_encode([
        "success" => false,
        "message" => "You already claimed today's reward. Please wait until tomorrow.",
        "claimed_days" => $claimedDays,
        "progress_points" => $progressData[$UID]["progress_points"]
    ]);
    exit;
}

// ===== TENTUKAN HARI SETERUSNYA =====
$day = count($claimedDays) + 1;

// ===== REWARD LIST (30 HARI) =====
$rewardMapping = [
    1  => ['item_id'=>1001,'amount'=>1,'points'=>5],
    2  => ['item_id'=>1002,'amount'=>2,'points'=>5],
    3  => ['item_id'=>1003,'amount'=>1,'points'=>5],
    4  => ['item_id'=>1004,'amount'=>3,'points'=>10],
    5  => ['item_id'=>1005,'amount'=>1,'points'=>10],
    6  => ['item_id'=>1006,'amount'=>2,'points'=>10],
    // ... sambung sampai 30 hari
    30 => ['item_id'=>1030,'amount'=>3,'points'=>20],
];

if (!isset($rewardMapping[$day])) {
    echo json_encode([
        "success" => false,
        "message" => "No reward for this day",
        "claimed_days" => $claimedDays
    ]);
    exit;
}

$itemPrototypeID = $rewardMapping[$day]['item_id'];
$amount          = $rewardMapping[$day]['amount'];
$points          = $rewardMapping[$day]['points'];

// ===== AUTO DETECT IMAGE BASED ON ITEM ID =====
$iconBaseUrl = "http://31.58.143.7/testApiBP/images/"; 
$imagePath   = $iconBaseUrl . $itemPrototypeID . ".png";

// ===== INSERT ITEM TO WEB INVENTORY =====
$sqlInsert = "
    INSERT INTO TblWebItemInfo (UID, CID, ItemPrototypeID, Amount)
    VALUES (?, ?, ?, ?)
";
$stmtInsert = odbc_prepare($Get_Game, $sqlInsert);
$ok = odbc_execute($stmtInsert, [$UID, $CharCID, $itemPrototypeID, $amount]);

if (!$ok) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to insert item",
        "sql" => $sqlInsert,
        "params" => [$UID, $CharCID, $itemPrototypeID, $amount]
    ]);
    exit;
}

// ===== UPDATE PROGRESS =====
$claimedDays[] = $day;
$progressData[$UID]["claimed_days"] = $claimedDays;
$progressData[$UID]["last_claim_date"] = $today;

// tambah point season progress
$progressData[$UID]["progress_points"] += $points;

// contoh target season 100 point unlock reward
$seasonTarget = 100;
$seasonComplete = $progressData[$UID]["progress_points"] >= $seasonTarget;

file_put_contents($progressFile, json_encode($progressData, JSON_PRETTY_PRINT));

// ===== SUCCESS =====
echo json_encode([
    "success" => true,
    "message" => "Reward for day {$day} claimed successfully!",
    "itemid" => $itemPrototypeID,
    "amount" => $amount,
    "image" => $imagePath,
    "claimed_days" => $claimedDays,
    "progress_points" => $progressData[$UID]["progress_points"],
    "season_complete" => $seasonComplete
]);
