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
foreach (['season_id', 'user_id', 'event_type', 'event_key'] as $field) {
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

$seasonId  = (int)$_POST['season_id'];
$userId    = (int)$_POST['user_id'];
$eventType = $_POST['event_type'];
$eventKey  = $_POST['event_key'];
$points    = isset($_POST['points']) && is_numeric($_POST['points']) ? (int)$_POST['points'] : 0;
$reason    = !empty($_POST['reason']) ? $_POST['reason'] : 'Admin test event';

$payload = [];
if (!empty($_POST['payload'])) {
    $decoded = json_decode($_POST['payload'], true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
}

try {
    $svc    = new JV_GameCoreService($sqlConnect);
    $result = $svc->recordEvent($seasonId, $userId, $eventType, $eventKey, $payload);

    $pointsAwarded = $result['points_awarded'];

    if (!$result['idempotent'] && $points > 0) {
        $pointsAwarded = $svc->awardPointsForEvent(
            $seasonId,
            $userId,
            $result['event_id'],
            $points,
            $reason
        );
    }

    $balance = $svc->getUserPointsBalance($seasonId, $userId);

    $response_data = [
        'api_status'    => 200,
        'event'         => [
            'event_id'   => $result['event_id'],
            'idempotent' => $result['idempotent'],
        ],
        'points_awarded' => $pointsAwarded,
        'balance'        => $balance,
    ];

} catch (Exception $e) {
    $response_data = [
        'api_status' => '500',
        'errors'     => ['error_id' => 5, 'error_text' => $e->getMessage()],
    ];
}
