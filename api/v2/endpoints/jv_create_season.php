<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../juveausrv/v2/services/GameCoreService.php';

// Admin-only endpoint
if (!Wo_IsAdmin()) {
    $response_data = [
        'api_status' => '403',
        'errors'     => ['error_id' => 1, 'error_text' => 'Admin access required'],
    ];
    return;
}

// Validate required fields
if (empty($_POST['name'])) {
    $response_data = [
        'api_status' => '400',
        'errors'     => ['error_id' => 2, 'error_text' => 'name (POST) is required'],
    ];
    return;
}

$name      = $_POST['name'];
$status    = 'draft';
$startsAt  = null;
$endsAt    = null;

$allowedStatuses = ['draft', 'active', 'ended'];
if (!empty($_POST['status'])) {
    if (!in_array($_POST['status'], $allowedStatuses, true)) {
        $response_data = [
            'api_status' => '400',
            'errors'     => ['error_id' => 3, 'error_text' => 'status must be one of: draft, active, ended'],
        ];
        return;
    }
    $status = $_POST['status'];
}

if (!empty($_POST['starts_at'])) {
    $startsAt = $_POST['starts_at'];
}
if (!empty($_POST['ends_at'])) {
    $endsAt = $_POST['ends_at'];
}

try {
    $stmt = $sqlConnect->prepare(
        'INSERT INTO jv_game_seasons (name, status, starts_at, ends_at) VALUES (?, ?, ?, ?)'
    );
    if (!$stmt) {
        throw new RuntimeException('Prepare failed: ' . $sqlConnect->error);
    }
    $stmt->bind_param('ssss', $name, $status, $startsAt, $endsAt);
    $stmt->execute();
    if ($stmt->errno) {
        throw new RuntimeException('Insert failed: ' . $stmt->error);
    }
    $seasonId = (int)$sqlConnect->insert_id;
    $stmt->close();

    $fetch = $sqlConnect->prepare(
        'SELECT id, name, status, starts_at, ends_at, created_at FROM jv_game_seasons WHERE id = ?'
    );
    $fetch->bind_param('i', $seasonId);
    $fetch->execute();
    $result = $fetch->get_result();
    $season = $result->fetch_assoc();
    $fetch->close();

    $response_data = [
        'api_status' => 200,
        'season'     => $season,
    ];

} catch (Exception $e) {
    $response_data = [
        'api_status' => '500',
        'errors'     => ['error_id' => 5, 'error_text' => $e->getMessage()],
    ];
}
