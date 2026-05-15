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
$missing = [];
foreach (['season_id', 'type', 'title'] as $field) {
    if (empty($_POST[$field])) {
        $missing[] = $field;
    }
}
if (!empty($missing)) {
    $response_data = [
        'api_status' => '400',
        'errors'     => ['error_id' => 2, 'error_text' => implode(', ', $missing) . ' (POST) is required'],
    ];
    return;
}

if (!is_numeric($_POST['season_id']) || (int)$_POST['season_id'] < 1) {
    $response_data = [
        'api_status' => '400',
        'errors'     => ['error_id' => 3, 'error_text' => 'season_id must be a positive integer'],
    ];
    return;
}

$seasonId    = (int)$_POST['season_id'];
$type        = $_POST['type'];
$title       = $_POST['title'];
$description = isset($_POST['description']) ? $_POST['description'] : null;
$points      = isset($_POST['points']) && is_numeric($_POST['points']) ? (int)$_POST['points'] : 0;
$configJson  = isset($_POST['config_json']) ? $_POST['config_json'] : null;
$isActive    = isset($_POST['is_active']) ? (int)(bool)$_POST['is_active'] : 1;
$startsAt    = !empty($_POST['starts_at']) ? $_POST['starts_at'] : null;
$endsAt      = !empty($_POST['ends_at'])   ? $_POST['ends_at']   : null;

try {
    $stmt = $sqlConnect->prepare(
        'INSERT INTO jv_game_challenges
            (season_id, type, title, description, points, config_json, is_active, starts_at, ends_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        throw new RuntimeException('Prepare failed: ' . $sqlConnect->error);
    }
    $stmt->bind_param('isssisiss', $seasonId, $type, $title, $description, $points, $configJson, $isActive, $startsAt, $endsAt);
    $stmt->execute();
    if ($stmt->errno) {
        throw new RuntimeException('Insert failed: ' . $stmt->error);
    }
    $challengeId = (int)$sqlConnect->insert_id;
    $stmt->close();

    $fetch = $sqlConnect->prepare(
        'SELECT id, season_id, type, title, description, points, config_json, is_active, starts_at, ends_at, created_at
         FROM jv_game_challenges WHERE id = ?'
    );
    $fetch->bind_param('i', $challengeId);
    $fetch->execute();
    $result    = $fetch->get_result();
    $challenge = $result->fetch_assoc();
    $fetch->close();

    $response_data = [
        'api_status' => 200,
        'challenge'  => $challenge,
    ];

} catch (Exception $e) {
    $response_data = [
        'api_status' => '500',
        'errors'     => ['error_id' => 5, 'error_text' => $e->getMessage()],
    ];
}
