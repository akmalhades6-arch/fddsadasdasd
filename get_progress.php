<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set("Asia/Kuala_Lumpur");
include 'config.php';

// ===== GET PARAMS =====
$UID = isset($_GET['UID']) ? (int)$_GET['UID'] : 0;
$CharCID = isset($_GET['CharCID']) ? (int)$_GET['CharCID'] : 0;

if ($UID <= 0 || $CharCID <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid request"]);
    exit;
}

// ===== PROGRESS FILE =====
$progressFile = __DIR__ . "/progress.json";

$progressData = [];
if (file_exists($progressFile)) {
    $json = file_get_contents($progressFile);
    $progressData = json_decode($json, true) ?: [];
}

// ===== DEFAULT DATA JIKA TIADA =====
if (!isset($progressData[$UID])) {
    $progressData[$UID] = [
        "claimed_days"   => [],
        "last_claim_date"=> null,
        "progress_points"=> 0
    ];
}

// ===== AMBIL DATA SEMASA =====
$claimedDays    = $progressData[$UID]["claimed_days"];
$lastClaimDate  = $progressData[$UID]["last_claim_date"];
$progressPoints = $progressData[$UID]["progress_points"];

// ===== KIRA CURRENT DAY =====
$currentDay = count($claimedDays) + 1;

// ===== MAKSIMUM PROGRESS =====
$progressMax = 100; // contoh 100 point = penuh
$progressPercent = 0;
if ($progressMax > 0) {
    $progressPercent = min(100, round(($progressPoints / $progressMax) * 100, 2));
}

// ===== RETURN JSON =====
echo json_encode([
    "success" => true,
    "data" => [
        "current_day"      => $currentDay,
        "claimed_days"     => $claimedDays,
        "progress_points"  => $progressPoints,
        "progress_percent" => $progressPercent,
        "last_claim_date"  => $lastClaimDate
    ]
]);
