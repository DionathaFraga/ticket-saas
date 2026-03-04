<?php
namespace Core;

class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        // If accessing via subdomain, restrict login to that tenant only
        $domainTenant = Tenant::domainTenant();

        if ($domainTenant) {
            $user = Database::fetch(
                "SELECT u.*, t.slug as tenant_slug, t.type as tenant_type, t.status as tenant_status, t.name as tenant_name
                 FROM users u JOIN tenants t ON u.tenant_id = t.id 
                 WHERE u.email = ? AND u.is_active = 1 AND t.status IN ('active','trial') AND u.tenant_id = ?",
                [$email, $domainTenant->id]
            );
        } else {
            // No domain restriction - find user in any active/trial tenant
            $user = Database::fetch(
                "SELECT u.*, t.slug as tenant_slug, t.type as tenant_type, t.status as tenant_status, t.name as tenant_name
                 FROM users u JOIN tenants t ON u.tenant_id = t.id 
                 WHERE u.email = ? AND u.is_active = 1 AND t.status IN ('active','trial')",
                [$email]
            );
        }

        // FALLBACK: Try without status filter to diagnose why login fails
        if (!$user) {
            $debug = Database::fetch(
                "SELECT u.id, u.email, u.is_active, u.password, u.role, t.id as tid, t.status as tenant_status, t.name as tenant_name
                 FROM users u JOIN tenants t ON u.tenant_id = t.id 
                 WHERE u.email = ?",
                [$email]
            );

            if ($debug) {
                // User exists but was filtered out - show specific reason
                if (!$debug->is_active) {
                    $_SESSION['flash'] = ['message' => 'Sua conta de usuário está desativada.', 'type' => 'danger'];
                    return false;
                }
                if (!in_array($debug->tenant_status, ['active', 'trial'])) {
                    if ($debug->tenant_status === 'suspended') {
                        $_SESSION['flash'] = ['message' => 'Sua conta está suspensa. Entre em contato com o administrador.', 'type' => 'danger'];
                    } else {
                        $_SESSION['flash'] = ['message' => 'Conta inativa (status: ' . $debug->tenant_status . '). Entre em contato com o administrador.', 'type' => 'danger'];
                    }
                    return false;
                }
                // Status is OK but still no match - maybe is_active is NULL?
                // Try direct login as fallback
                if (password_verify($password, $debug->password)) {
                    $user = Database::fetch(
                        "SELECT u.*, t.slug as tenant_slug, t.type as tenant_type, t.status as tenant_status, t.name as tenant_name
                         FROM users u JOIN tenants t ON u.tenant_id = t.id 
                         WHERE u.id = ?",
                        [$debug->id]
                    );
                }
            }
        }

        if (!$user || !password_verify($password, $user->password)) {
            return false;
        }

        // Check active license (skip for superadmin/master tenant)
        if ($user->tenant_type !== 'master' && $user->role !== 'superadmin') {
            if (!Tenant::hasActiveLicense($user->tenant_id)) {
                try {
                    $t = Database::fetch("SELECT status, trial_ends_at FROM tenants WHERE id = ?", [$user->tenant_id]);
                    if ($t && $t->status === 'trial' && !empty($t->trial_ends_at) && strtotime($t->trial_ends_at) < time()) {
                        $_SESSION['flash'] = ['message' => 'Seu período de teste expirou. Entre em contato com o parceiro para ativar sua conta.', 'type' => 'danger'];
                        return false;
                    }
                } catch (\Throwable $e) {}
                $_SESSION['flash'] = ['message' => 'Licença expirada ou inativa. Entre em contato com o administrador.', 'type' => 'danger'];
                return false;
            }
        }

        Database::update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = ?', [$user->id]);

        // Log de acesso
        try {
            Database::insert('user_login_log', [
                'tenant_id' => $user->tenant_id,
                'user_id' => $user->id,
                'action' => 'login',
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            ]);
        } catch (\Throwable $e) {} // tabela pode não existir ainda

        // Sessão recente
        try {
            Database::insert('user_sessions', [
                'tenant_id' => $user->tenant_id,
                'user_id' => $user->id,
                'session_id' => session_id(),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            ]);
        } catch (\Throwable $e) {} // tabela pode não existir ainda

        $_SESSION['user_id'] = $user->id;
        $_SESSION['tenant_id'] = $user->tenant_id;
        $_SESSION['user_role'] = $user->role;
        $_SESSION['tenant_type'] = $user->tenant_type;
        $_SESSION['tenant_slug'] = $user->tenant_slug;

        return true;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public static function user(): ?object
    {
        if (!self::check()) return null;

        return Database::fetch(
            "SELECT u.*, t.name as tenant_name, t.slug as tenant_slug, t.type as tenant_type
             FROM users u JOIN tenants t ON u.tenant_id = t.id WHERE u.id = ?",
            [$_SESSION['user_id']]
        );
    }

    public static function id(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    public static function tenantId(): ?int
    {
        return $_SESSION['tenant_id'] ?? null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user_role'] ?? null;
    }

    public static function isSuperAdmin(): bool
    {
        return self::role() === 'superadmin';
    }

    public static function isAdmin(): bool
    {
        return in_array(self::role(), ['superadmin', 'admin']);
    }

    public static function isPartnerAdmin(): bool
    {
        return self::role() === 'partner_admin';
    }

    public static function isAgent(): bool
    {
        return in_array(self::role(), ['superadmin', 'admin', 'partner_admin', 'agent']);
    }

    public static function can(string $permission): bool
    {
        $role = self::role();
        $permissions = [
            'superadmin' => ['*'],
            'admin' => ['tickets.*', 'clients.*', 'reports.*', 'departments.*', 'settings.*', 'users.*', 'kb.*'],
            'partner_admin' => ['tickets.*', 'clients.*', 'reports.*', 'departments.*', 'settings.branding', 'users.*', 'licenses.view', 'sub_tenants.*'],
            'agent' => ['tickets.view', 'tickets.create', 'tickets.reply', 'tickets.assign', 'clients.view', 'kb.view'],
            'client' => ['tickets.view_own', 'tickets.create', 'tickets.reply_own', 'kb.view'],
        ];

        $userPerms = $permissions[$role] ?? [];
        if (in_array('*', $userPerms)) return true;

        foreach ($userPerms as $perm) {
            if ($perm === $permission) return true;
            if (str_ends_with($perm, '.*') && str_starts_with($permission, rtrim($perm, '.*'))) return true;
        }
        return false;
    }

    public static function logout(): void
    {
        // Log de saída
        if (self::check()) {
            try {
                Database::insert('user_login_log', [
                    'tenant_id' => self::tenantId(),
                    'user_id' => self::id(),
                    'action' => 'logout',
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                    'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
                ]);
            } catch (\Throwable $e) {}
            // Desativar sessão
            try {
                Database::update('user_sessions', ['is_active' => 0], 'session_id = ? AND user_id = ?', [session_id(), self::id()]);
            } catch (\Throwable $e) {}
        }
        session_destroy();
        $_SESSION = [];
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: /login');
            exit;
        }
    }

    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        if (!in_array(self::role(), $roles)) {
            http_response_code(403);
            die('Acesso negado.');
        }
    }
}
