<?php
declare(strict_types=1);

/** Return the authenticated user or null. */
function current_user(): ?array
{
    static $loadedId = null;
    static $user = null;

    $sessionId = $_SESSION['user_id'] ?? null;
    if (!$sessionId) {
        return null;
    }

    if ($loadedId === (int) $sessionId) {
        return $user;
    }

    $loadedId = (int) $sessionId;
    $stmt = db()->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $loadedId]);
    $found = $stmt->fetch();

    if (!$found || $found['status'] !== 'active') {
        unset($_SESSION['user_id']);
        $user = null;
        return null;
    }

    $user = $found;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function user_role(): ?string
{
    return current_user()['role'] ?? null;
}

function is_admin(): bool
{
    return user_role() === 'admin';
}

function is_owner(): bool
{
    return user_role() === 'owner';
}

function is_customer(): bool
{
    return user_role() === 'customer';
}

/** Log a user in with a fresh session id. */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));

    $stmt = db()->prepare("UPDATE users SET last_login_at = :now WHERE id = :id");
    $stmt->execute([':now' => now_utc(), ':id' => (int) $user['id']]);
}

function logout_user(): void
{
    unset($_SESSION['user_id'], $_SESSION['_owner_id']);
    session_regenerate_id(true);
}

/** Redirect guests to the login page. */
function require_login(): void
{
    if (!is_logged_in()) {
        flash('info', 'Please sign in to continue.');
        $next = current_path();
        redirect('/login?next=' . urlencode($next));
    }
}

/** Require one of the given roles. */
function require_role(string ...$roles): void
{
    require_login();
    if (!in_array(user_role(), $roles, true)) {
        abort(403, 'Your account does not have permission to view this page.');
    }
}

/** Owner profile row for a user (or current user). */
function owner_profile(?int $userId = null): ?array
{
    $userId ??= (int) (current_user()['id'] ?? 0);
    if ($userId <= 0) {
        return null;
    }
    $stmt = db()->prepare("SELECT * FROM shop_owners WHERE user_id = :uid LIMIT 1");
    $stmt->execute([':uid' => $userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Require an owner account (any approval status). */
function require_owner_account(): array
{
    require_role('owner');
    $owner = owner_profile();
    if (!$owner) {
        abort(403, 'No shop-owner profile is linked to this account.');
    }
    return $owner;
}

/** Determine whether the current user may manage a shop row. */
function can_manage_shop(array $shop): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    if ($user['role'] === 'admin') {
        return true;
    }
    if ($user['role'] !== 'owner') {
        return false;
    }
    $owner = owner_profile();
    return $owner !== null && (int) $owner['id'] === (int) $shop['owner_id'];
}

/** Landing page after login, by role. */
function dashboard_url(?array $user = null): string
{
    $user ??= current_user();
    return match ($user['role'] ?? '') {
        'admin'  => url('/admin'),
        'owner'  => url('/owner'),
        default  => url('/'),
    };
}

/** Number of unread-ish pending items for admin nav badges. */
function admin_pending_counts(): array
{
    static $counts = null;
    if ($counts !== null) {
        return $counts;
    }
    $pdo = db();
    $counts = [
        'owners' => (int) $pdo->query("SELECT COUNT(*) FROM shop_owners WHERE approval_status = 'pending'")->fetchColumn(),
        'shops'  => (int) $pdo->query("SELECT COUNT(*) FROM shops WHERE status = 'pending'")->fetchColumn(),
        'reviews' => (int) $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'published'")->fetchColumn(),
    ];
    return $counts;
}
