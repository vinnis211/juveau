<?php

class JV_GameCoreService
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    // -------------------------------------------------------------------------
    // Returns the id of the most recent active season, or null.
    // -------------------------------------------------------------------------
    public function getActiveSeasonId(): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM jv_game_seasons WHERE status = ? ORDER BY id DESC LIMIT 1'
        );
        if (!$stmt) {
            throw new RuntimeException('getActiveSeasonId prepare failed: ' . $this->db->error);
        }
        $status = 'active';
        $stmt->bind_param('s', $status);
        $stmt->execute();
        $stmt->bind_result($id);
        $found = $stmt->fetch();
        $stmt->close();

        return ($found && $id !== null) ? (int)$id : null;
    }

    // -------------------------------------------------------------------------
    // Attempts an INSERT guarded by the UNIQUE(season_id, event_key) constraint.
    // On duplicate-key (errno 1062) fetches the existing row instead of retrying
    // with a SELECT-first pattern, which is a race condition.
    // Returns: ['event_id' => int, 'idempotent' => bool, 'points_awarded' => int]
    // -------------------------------------------------------------------------
    public function recordEvent(
        int    $seasonId,
        int    $userId,
        string $eventType,
        string $eventKey,
        array  $payload = [],
        ?int   $teamId  = null
    ): array {
        $payloadJson = !empty($payload) ? json_encode($payload) : null;

        $stmt = $this->db->prepare(
            'INSERT INTO jv_game_events
                (season_id, user_id, team_id, event_type, event_key, payload_json)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) {
            throw new RuntimeException('recordEvent INSERT prepare failed: ' . $this->db->error);
        }
        $stmt->bind_param('iiisss', $seasonId, $userId, $teamId, $eventType, $eventKey, $payloadJson);
        $stmt->execute();
        $errno = $stmt->errno;
        $stmt->close();

        if ($errno === 0) {
            $eventId = (int)$this->db->insert_id;
            return [
                'event_id'      => $eventId,
                'idempotent'    => false,
                'points_awarded' => 0,
            ];
        }

        // Duplicate-key — fetch the existing row
        if ($errno === 1062) {
            $stmt2 = $this->db->prepare(
                'SELECT id FROM jv_game_events WHERE season_id = ? AND event_key = ? LIMIT 1'
            );
            if (!$stmt2) {
                throw new RuntimeException('recordEvent SELECT prepare failed: ' . $this->db->error);
            }
            $stmt2->bind_param('is', $seasonId, $eventKey);
            $stmt2->execute();
            $stmt2->bind_result($existingId);
            $stmt2->fetch();
            $stmt2->close();

            $pointsAwarded = $this->_sumLedgerForEvent((int)$existingId);

            return [
                'event_id'       => (int)$existingId,
                'idempotent'     => true,
                'points_awarded' => $pointsAwarded,
            ];
        }

        throw new RuntimeException('recordEvent INSERT failed (errno ' . $errno . '): ' . $this->db->error);
    }

    // -------------------------------------------------------------------------
    // Writes one ledger row for a game event. Guards against double-award by
    // checking for an existing ledger row with the same source_event_id.
    // Returns points awarded (new or previously recorded).
    // -------------------------------------------------------------------------
    public function awardPointsForEvent(
        int    $seasonId,
        int    $userId,
        int    $eventId,
        int    $pointsDelta,
        string $reason,
        ?int   $teamId = null
    ): int {
        $existCheck = $this->db->prepare(
            'SELECT id FROM jv_points_ledger WHERE source_event_id = ? LIMIT 1'
        );
        if (!$existCheck) {
            throw new RuntimeException('awardPointsForEvent existence check prepare failed: ' . $this->db->error);
        }
        $existCheck->bind_param('i', $eventId);
        $existCheck->execute();
        $existCheck->bind_result($priorId);
        $rowExists = $existCheck->fetch() === true;
        $existCheck->close();

        if ($rowExists) {
            return $this->_sumLedgerForEvent($eventId);
        }

        $sourceType = 'game_event';
        $stmt = $this->db->prepare(
            'INSERT INTO jv_points_ledger
                (season_id, user_id, team_id, source_type, source_event_id, points_delta, reason)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) {
            throw new RuntimeException('awardPointsForEvent prepare failed: ' . $this->db->error);
        }
        $stmt->bind_param('iiisiis', $seasonId, $userId, $teamId, $sourceType, $eventId, $pointsDelta, $reason);
        $stmt->execute();
        if ($stmt->errno) {
            $err = $stmt->error;
            $stmt->close();
            throw new RuntimeException('awardPointsForEvent INSERT failed: ' . $err);
        }
        $stmt->close();

        return $pointsDelta;
    }

    // -------------------------------------------------------------------------
    // Social points entry point — called by PR1b from inside Wo_RegisterPoint().
    // No idempotency check: caller is responsible for invoking only when an award
    // should happen. One row per call by design.
    // Returns points awarded.
    // -------------------------------------------------------------------------
    public function awardSocialPoints(
        int    $seasonId,
        int    $userId,
        int    $pointsDelta,
        string $reason,
        string $sourceRef,
        ?int   $teamId = null
    ): int {
        $sourceType = 'social_action';
        $stmt = $this->db->prepare(
            'INSERT INTO jv_points_ledger
                (season_id, user_id, team_id, source_type, source_ref, source_event_id, points_delta, reason)
             VALUES (?, ?, ?, ?, ?, NULL, ?, ?)'
        );
        if (!$stmt) {
            throw new RuntimeException('awardSocialPoints prepare failed: ' . $this->db->error);
        }
        $stmt->bind_param('iiissis', $seasonId, $userId, $teamId, $sourceType, $sourceRef, $pointsDelta, $reason);
        $stmt->execute();
        if ($stmt->errno) {
            $err = $stmt->error;
            $stmt->close();
            throw new RuntimeException('awardSocialPoints INSERT failed: ' . $err);
        }
        $stmt->close();

        return $pointsDelta;
    }

    // -------------------------------------------------------------------------
    // Returns SUM(points_delta) for a user in a season. Returns 0 if no rows.
    // -------------------------------------------------------------------------
    public function getUserPointsBalance(int $seasonId, int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(points_delta), 0) FROM jv_points_ledger WHERE season_id = ? AND user_id = ?'
        );
        if (!$stmt) {
            throw new RuntimeException('getUserPointsBalance prepare failed: ' . $this->db->error);
        }
        $stmt->bind_param('ii', $seasonId, $userId);
        $stmt->execute();
        $stmt->bind_result($sum);
        $stmt->fetch();
        $stmt->close();

        return (int)$sum;
    }

    // -------------------------------------------------------------------------
    // Private: sum ledger rows for a given source_event_id.
    // Returns 0 if no rows exist (used to detect whether an award already happened).
    // -------------------------------------------------------------------------
    private function _sumLedgerForEvent(int $eventId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(points_delta), 0) FROM jv_points_ledger WHERE source_event_id = ?'
        );
        if (!$stmt) {
            throw new RuntimeException('_sumLedgerForEvent prepare failed: ' . $this->db->error);
        }
        $stmt->bind_param('i', $eventId);
        $stmt->execute();
        $stmt->bind_result($sum);
        $stmt->fetch();
        $stmt->close();

        return (int)$sum;
    }
}
