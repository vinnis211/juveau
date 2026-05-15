# PR1a: Game Core Foundation

## What PR1a adds

- **SQL migration** `juveausrv/v2/migrations/001_game_core.sql` — creates four new tables (`jv_game_seasons`, `jv_game_challenges`, `jv_game_events`, `jv_points_ledger`).
- **Service class** `juveausrv/v2/services/GameCoreService.php` — pure PHP class (`JV_GameCoreService`) with prepared-statement access to the four tables.
- **Three admin-only API endpoints** in `api/v2/endpoints/`:
  - `jv_create_season.php` — create a game season.
  - `jv_create_challenge.php` — create a challenge inside a season.
  - `jv_emit_event.php` — record a game event and optionally award points (admin test harness).

## What PR1a intentionally does NOT change

- No existing WoWonder files are modified.
- `Wo_RegisterPoint()` and all code under `assets/includes/` are untouched.
- No UI, frontend pages, or URL rewrites are added.
- No third-party dependencies are introduced.
- Social points (`awardSocialPoints`) is implemented in the service but nothing calls it yet — that wire-up belongs to PR1b.

---

## Applying the migration

### MySQL CLI (staging)

```bash
mysql -u <db_user> -p <db_name> < /path/to/juveausrv/v2/migrations/001_game_core.sql
```

Example for a typical cPanel host:

```bash
mysql -u juvelupl_user -p juvelupl_db < ~/public_html/juveausrv/v2/migrations/001_game_core.sql
```

### phpMyAdmin

1. Log in to phpMyAdmin and select the correct database.
2. Click the **Import** tab.
3. Click **Choose File** and select `001_game_core.sql`.
4. Leave charset as `utf8mb4`, click **Go**.
5. Confirm the four `jv_` tables appear in the left-hand table list.

### Rollback

To undo the migration, run the commented DROP statements at the bottom of the file (reverse dependency order):

```sql
DROP TABLE IF EXISTS `jv_points_ledger`;
DROP TABLE IF EXISTS `jv_game_events`;
DROP TABLE IF EXISTS `jv_game_challenges`;
DROP TABLE IF EXISTS `jv_game_seasons`;
```

---

## End-to-end curl walkthrough

Replace `YOUR_SERVER_KEY` and `YOUR_ACCESS_TOKEN` with real values from Admin Panel > API Settings.  
Replace `https://example.com` with your site URL.

### 1. Create an active season

```bash
curl -s -X POST "https://example.com/api-v2.php?type=jv_create_season&access_token=YOUR_ACCESS_TOKEN" \
  -d "server_key=YOUR_SERVER_KEY" \
  -d "name=Season 1" \
  -d "status=active" \
  | python3 -m json.tool
```

Expected response:

```json
{
  "api_status": 200,
  "season": {
    "id": "1",
    "name": "Season 1",
    "status": "active",
    "starts_at": null,
    "ends_at": null,
    "created_at": "2026-04-18 12:00:00"
  }
}
```

Note the `season.id` (e.g. `1`) — use it in the next steps as `SEASON_ID`.

### 2. Create a challenge worth 50 points

```bash
curl -s -X POST "https://example.com/api-v2.php?type=jv_create_challenge&access_token=YOUR_ACCESS_TOKEN" \
  -d "server_key=YOUR_SERVER_KEY" \
  -d "season_id=1" \
  -d "type=post_activity" \
  -d "title=First Post Challenge" \
  -d "points=50" \
  | python3 -m json.tool
```

Expected response:

```json
{
  "api_status": 200,
  "challenge": {
    "id": "1",
    "season_id": "1",
    "type": "post_activity",
    "title": "First Post Challenge",
    "points": "50",
    "is_active": "1",
    ...
  }
}
```

### 3. Emit an event (first time — should award 50 points)

```bash
curl -s -X POST "https://example.com/api-v2.php?type=jv_emit_event&access_token=YOUR_ACCESS_TOKEN" \
  -d "server_key=YOUR_SERVER_KEY" \
  -d "season_id=1" \
  -d "user_id=2" \
  -d "event_type=post_activity" \
  -d "event_key=test-001" \
  -d "points=50" \
  -d "reason=Admin test award" \
  | python3 -m json.tool
```

Expected response — `points_awarded=50`, `balance=50`, `idempotent=false`:

```json
{
  "api_status": 200,
  "event": {
    "event_id": 1,
    "idempotent": false
  },
  "points_awarded": 50,
  "balance": 50
}
```

### 4. Emit the same event again — idempotency check

```bash
curl -s -X POST "https://example.com/api-v2.php?type=jv_emit_event&access_token=YOUR_ACCESS_TOKEN" \
  -d "server_key=YOUR_SERVER_KEY" \
  -d "season_id=1" \
  -d "user_id=2" \
  -d "event_type=post_activity" \
  -d "event_key=test-001" \
  -d "points=50" \
  -d "reason=Admin test award" \
  | python3 -m json.tool
```

Expected response — `idempotent=true`, `points_awarded=50` (previously awarded, no new ledger row), `balance=50` (unchanged):

```json
{
  "api_status": 200,
  "event": {
    "event_id": 1,
    "idempotent": true
  },
  "points_awarded": 50,
  "balance": 50
}
```

---

## Troubleshooting

| Symptom | Likely cause | Fix |
|---------|-------------|-----|
| `Table 'jv_game_seasons' doesn't exist` (500) | Migration not applied | Run `001_game_core.sql` against the database |
| `api_status: 404` with `error_text: "Error: invalid server key"` | Wrong `server_key` in request | Check Admin Panel > API Settings > Manage API Server Key |
| `api_status: 404` with `error_text: "Not authorized"` / `"Invalid or expired access_token"` | Bad or expired `access_token` | Re-authenticate via `?type=auth` to get a fresh token |
| `api_status: 403` with `error_message: "Admin access required"` | The authenticated user is not an admin | Use an admin account's `access_token`, or grant admin in Admin Panel > Users |
| `api_status: 500` with a DB error message | Unexpected database error | Check the PHP error log (`api/v2/endpoints/php-error.log` or server's `error_log`) |

---

## PR1b note

PR1b will call `JV_GameCoreService::awardSocialPoints()` from inside `Wo_RegisterPoint()` to route social interaction points through `jv_points_ledger`. The method signature is already in place in PR1a — no service changes will be needed in PR1b for that integration.
