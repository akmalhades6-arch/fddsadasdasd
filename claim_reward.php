<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set("Asia/Kuala_Lumpur");
include 'config.php';

// ==========================
// ===== CONFIGURATION =====
// ==========================
define('PROGRESS_FILE', __DIR__ . '/progress.json');
define('ICON_BASE_URL', 'http://31.58.143.7/testApiBP/images/');
define('SEASON_TARGET', 100);

// ==========================
// ===== REWARD MAPPING =====
// ==========================
$rewardMapping = [
    1  => ['item_id'=>1001,'amount'=>1,'points'=>5,'item_name'=>'Health Potion','rarity'=>'common'],
    2  => ['item_id'=>1002,'amount'=>2,'points'=>5,'item_name'=>'Mana Potion','rarity'=>'common'],
    3  => ['item_id'=>1003,'amount'=>1,'points'=>5,'item_name'=>'Experience Scroll','rarity'=>'common'],
    4  => ['item_id'=>1004,'amount'=>3,'points'=>10,'item_name'=>'Gold Coins','rarity'=>'common'],
    5  => ['item_id'=>1005,'amount'=>1,'points'=>10,'item_name'=>'Weapon Upgrade Stone','rarity'=>'uncommon'],
    6  => ['item_id'=>1006,'amount'=>2,'points'=>10,'item_name'=>'Armor Repair Kit','rarity'=>'common'],
    7  => ['item_id'=>1007,'amount'=>1,'points'=>15,'item_name'=>'Rare Gem','rarity'=>'rare'],
    8  => ['item_id'=>1008,'amount'=>1,'points'=>15,'item_name'=>'Speed Boost Potion','rarity'=>'uncommon'],
    9  => ['item_id'=>1009,'amount'=>2,'points'=>15,'item_name'=>'Defense Scroll','rarity'=>'uncommon'],
    10 => ['item_id'=>1010,'amount'=>1,'points'=>20,'item_name'=>'Epic Sword','rarity'=>'epic'],
    11 => ['item_id'=>1011,'amount'=>1,'points'=>5,'item_name'=>'Basic Shield','rarity'=>'common'],
    12 => ['item_id'=>1012,'amount'=>3,'points'=>10,'item_name'=>'Magic Crystals','rarity'=>'uncommon'],
    13 => ['item_id'=>1013,'amount'=>1,'points'=>10,'item_name'=>'Teleport Stone','rarity'=>'uncommon'],
    14 => ['item_id'=>1014,'amount'=>2,'points'=>15,'item_name'=>'Strength Potion','rarity'=>'uncommon'],
    15 => ['item_id'=>1015,'amount'=>1,'points'=>20,'item_name'=>'Legendary Ring','rarity'=>'legendary'],
    16 => ['item_id'=>1016,'amount'=>1,'points'=>5,'item_name'=>'Basic Helmet','rarity'=>'common'],
    17 => ['item_id'=>1017,'amount'=>2,'points'=>10,'item_name'=>'Energy Drink','rarity'=>'common'],
    18 => ['item_id'=>1018,'amount'=>1,'points'=>15,'item_name'=>'Magic Spell Book','rarity'=>'rare'],
    19 => ['item_id'=>1019,'amount'=>3,'points'=>15,'item_name'=>'Diamond Dust','rarity'=>'rare'],
    20 => ['item_id'=>1020,'amount'=>1,'points'=>25,'item_name'=>'Mythic Armor','rarity'=>'mythic'],
    21 => ['item_id'=>1021,'amount'=>1,'points'=>10,'item_name'=>'Fire Scroll','rarity'=>'uncommon'],
    22 => ['item_id'=>1022,'amount'=>2,'points'=>10,'item_name'=>'Ice Potions','rarity'=>'uncommon'],
    23 => ['item_id'=>1023,'amount'=>1,'points'=>15,'item_name'=>'Thunder Staff','rarity'=>'rare'],
    24 => ['item_id'=>1024,'amount'=>3,'points'=>20,'item_name'=>'Platinum Coins','rarity'=>'rare'],
    25 => ['item_id'=>1025,'amount'=>1,'points'=>25,'item_name'=>'Dragon Scale','rarity'=>'epic'],
    26 => ['item_id'=>1026,'amount'=>1,'points'=>15,'item_name'=>'Phoenix Feather','rarity'=>'epic'],
    27 => ['item_id'=>1027,'amount'=>2,'points'=>20,'item_name'=>'Elixir of Life','rarity'=>'epic'],
    28 => ['item_id'=>1028,'amount'=>1,'points'=>25,'item_name'=>'Celestial Orb','rarity'=>'legendary'],
    29 => ['item_id'=>1029,'amount'=>1,'points'=>30,'item_name'=>'Divine Weapon','rarity'=>'legendary'],
    30 => ['item_id'=>1030,'amount'=>3,'points'=>50,'item_name'=>'Ultimate Treasure Chest','rarity'=>'mythic'],
];

// ==========================
// ===== FUNCTIONS =========
// ==========================
function loadProgress() {
    if(file_exists(PROGRESS_FILE)) {
        $data = json_decode(file_get_contents(PROGRESS_FILE), true);
        return is_array($data) ? $data : [];
    }
    return [];
}

function saveProgress($data) {
    file_put_contents(PROGRESS_FILE, json_encode($data, JSON_PRETTY_PRINT));
}

function respond($data) {
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

function getFinalImagePath($item_id) {
    $localPath = __DIR__ . "/images/{$item_id}.png";
    $remotePath = ICON_BASE_URL . "{$item_id}.png";
    $fallback = ICON_BASE_URL . "default_item.png";
    return file_exists($localPath) ? $remotePath : $fallback;
}

// ==========================
// ===== MAIN LOGIC ========
// ==========================
$input = json_decode(file_get_contents('php://input'), true);
$UID = isset($input['UID']) ? (int)$input['UID'] : 0;
$CharCID = isset($input['CharCID']) ? (int)$input['CharCID'] : 0;

if($UID <=0 || $CharCID <=0) {
    respond(["success"=>false,"message"=>"Invalid UID or CharCID"]);
}

$progress = loadProgress();
if(!isset($progress[$UID])) {
    $progress[$UID] = [
        "claimed_days"=>[],
        "last_claim_date"=>null,
        "progress_points"=>0,
        "season_reward_claimed"=>false
    ];
}

$today = date("Y-m-d");
$claimedDays = $progress[$UID]["claimed_days"];
$lastClaim = $progress[$UID]["last_claim_date"] ?? null;

// ===== 1x claim per day
if($lastClaim === $today) {
    respond([
        "success"=>false,
        "message"=>"You already claimed today.",
        "claimed_days"=>$claimedDays,
        "progress_points"=>$progress[$UID]["progress_points"]
    ]);
}

// ===== NEXT DAY REWARD
$day = count($claimedDays) + 1;
if(!isset($rewardMapping[$day])) {
    respond([
        "success"=>false,
        "message"=>"No reward available for day {$day}.",
        "claimed_days"=>$claimedDays,
        "progress_points"=>$progress[$UID]["progress_points"]
    ]);
}

$reward = $rewardMapping[$day];
$item_id = $reward['item_id'];
$amount = $reward['amount'];
$points = $reward['points'];
$item_name = $reward['item_name'];
$rarity = $reward['rarity'];
$image = getFinalImagePath($item_id);
$image_exists = $image !== (ICON_BASE_URL . "default_item.png");

// ===== INSERT INTO WEB INVENTORY
$sql = "INSERT INTO TblWebItemInfo (UID, CID, ItemPrototypeID, Amount) VALUES (?, ?, ?, ?)";
$stmt = odbc_prepare($Get_Game, $sql);
$ok = odbc_execute($stmt, [$UID, $CharCID, $item_id, $amount]);
if(!$ok) {
    $error = odbc_errormsg($Get_Game);
    respond(["success"=>false,"message"=>"Database insert failed","error"=>$error]);
}

// ===== UPDATE PROGRESS
$claimedDays[] = $day;
$progress[$UID]["claimed_days"] = $claimedDays;
$progress[$UID]["last_claim_date"] = $today;
$progress[$UID]["progress_points"] += $points;

$currentPoints = $progress[$UID]["progress_points"];
$seasonComplete = $currentPoints >= SEASON_TARGET;

saveProgress($progress);

// ===== RESPONSE JSON
respond([
    "success"=>true,
    "message"=>"🎉 Day {$day} reward claimed successfully!",
    "day"=>$day,
    "itemid"=>$item_id,
    "item_name"=>$item_name,
    "amount"=>$amount,
    "rarity"=>$rarity,
    "points"=>$points,
    "image"=>$image,
    "image_exists"=>$image_exists,
    "claimed_days"=>$claimedDays,
    "total_claimed"=>count($claimedDays),
    "progress_points"=>$currentPoints,
    "season_complete"=>$seasonComplete,
    "season_progress_percent"=>round(($currentPoints/SEASON_TARGET)*100,1),
    "next_reward_day"=>($day<30)?$day+1:null,
    "next_reward_available"=>($day<30)
]);
?>
