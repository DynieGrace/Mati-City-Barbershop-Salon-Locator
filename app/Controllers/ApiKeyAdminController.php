<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Api\ApiKeyFactory;

/**
 * Administrator screen for issuing and revoking API credentials. The raw key is
 * shown once, immediately after creation; the database stores only its hash.
 */
final class ApiKeyAdminController
{
    public static function index(): void
    {
        require_role('admin');
        self::render();
    }

    public static function store(): void
    {
        require_role('admin');
        require_csrf();

        $userId = (int) post('user_id', 0);
        $name = trim((string) post('name'));
        $scopes = $_POST['scopes'] ?? [];
        $days = (int) post('expires_days', 90);
        $scopes = is_array($scopes) ? ApiKeyFactory::normaliseScopes($scopes) : [];

        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Give the key a short name (1–100 characters).';
        }
        if ($scopes === []) {
            $errors['scopes'] = 'Choose at least one scope.';
        }

        $stmt = db()->prepare("SELECT id FROM users WHERE id = :id AND role IN ('admin', 'owner') AND status = 'active'");
        $stmt->execute([':id' => $userId]);
        if (!$stmt->fetchColumn()) {
            $errors['user_id'] = 'Choose an active administrator or shop-owner account.';
        }

        if ($errors !== []) {
            self::render(['errors' => $errors, 'values' => ['user_id' => $userId, 'name' => $name, 'scopes' => $scopes, 'expires_days' => $days]]);
            return;
        }

        $expiresAt = $days > 0 ? gmdate('Y-m-d H:i:s', time() + ($days * 86400)) : null;
        $created = ApiKeyFactory::create($userId, $name, $scopes, $expiresAt);
        self::render(['newKey' => $created['raw'], 'newKeyName' => $name]);
    }

    public static function revoke(string $id): void
    {
        require_role('admin');
        require_csrf();

        $stmt = db()->prepare('UPDATE api_keys SET revoked_at = :revoked WHERE id = :id AND revoked_at IS NULL');
        $stmt->execute([':revoked' => now_utc(), ':id' => (int) $id]);

        flash('success', 'API key revoked. Any client using it will receive 401 responses.');
        redirect('/admin/api-keys');
    }

    private static function render(array $extra = []): void
    {
        $stmt = db()->query(
            "SELECT k.*, u.name AS user_name, u.email AS user_email, u.role AS user_role
             FROM api_keys k
             JOIN users u ON u.id = k.user_id
             ORDER BY k.revoked_at IS NOT NULL ASC, k.created_at DESC"
        );

        $owners = db()->query(
            "SELECT id, name, email, role FROM users
             WHERE role IN ('admin', 'owner') AND status = 'active'
             ORDER BY role ASC, name ASC"
        )->fetchAll();

        view('admin/api-keys', array_merge([
            'pageTitle' => 'API keys — ' . config('name'),
            'bodyClass' => 'page-dashboard',
            'activeNav' => 'api-keys',
            'keys'      => $stmt->fetchAll(),
            'owners'    => $owners,
            'scopes'    => ApiKeyFactory::SCOPES,
            'errors'    => [],
            'values'    => ['user_id' => 0, 'name' => '', 'scopes' => ['shops:read'], 'expires_days' => 90],
            'newKey'    => null,
            'newKeyName'=> null,
        ], $extra), 'dashboard');
    }
}
