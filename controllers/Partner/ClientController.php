<?php
namespace Controllers\Partner;

use Core\{Controller, Auth, Database, Tenant};

class ClientController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('superadmin', 'partner_admin');
        $tid = Auth::tenantId();

        $clients = Database::fetchAll(
            "SELECT t.*, p.name as plan_name,
                    l.status as license_status, l.expires_at as license_expires,
                    (SELECT COUNT(*) FROM users u WHERE u.tenant_id = t.id) as user_count,
                    (SELECT COUNT(*) FROM tickets tk WHERE tk.tenant_id = t.id) as ticket_count
             FROM tenants t
             LEFT JOIN plans p ON t.plan_id = p.id
             LEFT JOIN licenses l ON l.tenant_id = t.id AND l.status = 'active'
             WHERE t.parent_id = ?
             ORDER BY t.created_at DESC",
            [$tid]
        );

        $usage = Tenant::licenseUsage($tid);

        $this->view('partner/clients/index', compact('clients', 'usage'));
    }

    public function create(): void
    {
        Auth::requireRole('superadmin', 'partner_admin');

        $canCreate = true;
        $usage = null;
        if (!Auth::isSuperAdmin()) {
            $canCreate = Tenant::canCreateLicense(Auth::tenantId());
            $usage = Tenant::licenseUsage(Auth::tenantId());
        }

        $plans = Database::fetchAll("SELECT * FROM plans WHERE is_active = 1 AND slug NOT IN ('partner') ORDER BY price_monthly");
        if (empty($plans)) {
            $plans = Database::fetchAll("SELECT * FROM plans WHERE is_active = 1 ORDER BY price_monthly");
        }

        $this->view('partner/clients/form', [
            'client' => null,
            'plans' => $plans,
            'canCreate' => $canCreate,
            'usage' => $usage,
        ]);
    }

    public function store(): void
    {
        Auth::requireRole('superadmin', 'partner_admin');

        $data = $this->validate([
            'name' => 'required|min:3',
            'admin_name' => 'required|min:3',
            'admin_email' => 'required|email',
            'admin_password' => 'required|min:6',
            'plan_id' => 'required',
        ]);

        // Check quota
        if (!Auth::isSuperAdmin()) {
            if (!Tenant::canCreateLicense(Auth::tenantId())) {
                $_SESSION['flash'] = ['message' => 'Limite de licenças atingido! Contate o administrador.', 'type' => 'danger'];
                $this->redirect('/partner/clients');
                return;
            }
        }

        // Check email unique
        $exists = Database::fetch("SELECT id FROM users WHERE email = ?", [$data['admin_email']]);
        if ($exists) {
            $_SESSION['flash'] = ['message' => 'Este email já está em uso por outro usuário.', 'type' => 'danger'];
            $this->redirect('/partner/clients/create');
            return;
        }

        try {
            // Trial config
            $trialEnabled = $this->input('trial_enabled') === '1';
            $trialDays = (int)($this->input('trial_days') ?: 7);
            $trialEndsAt = null;
            $status = 'active';

            if ($trialEnabled && $trialDays > 0) {
                $trialEndsAt = date('Y-m-d', strtotime("+{$trialDays} days"));
                $status = 'trial';
            }

            // Subdomain (required for partners)
            $clientType = $this->input('client_type', 'client');
            $subdomain = strtolower(preg_replace('/[^a-z0-9\-]/', '', $this->input('subdomain', '')));
            $domain = $subdomain ? $subdomain . '.helpboot.com.br' : null;

            if ($clientType === 'partner' && !$subdomain) {
                $_SESSION['flash'] = ['message' => 'Subdomínio é obrigatório para parceiros.', 'type' => 'danger'];
                $this->redirect('/partner/clients/create');
                return;
            }

            if ($domain) {
                $domainExists = Database::fetch("SELECT id FROM tenants WHERE domain = ?", [$domain]);
                if ($domainExists) {
                    $_SESSION['flash'] = ['message' => 'Subdomínio já em uso.', 'type' => 'danger'];
                    $this->redirect('/partner/clients/create');
                    return;
                }
            }

            $createData = [
                'name' => $data['name'],
                'type' => $clientType,
                'parent_id' => Auth::tenantId(),
                'plan_id' => (int)$data['plan_id'],
                'admin_name' => $data['admin_name'],
                'admin_email' => $data['admin_email'],
                'admin_password' => $data['admin_password'],
                'status' => $status,
            ];

            if ($domain) {
                $createData['domain'] = $domain;
            }
            if ($clientType === 'partner') {
                $createData['max_licenses'] = (int)($this->input('max_licenses') ?: 10);
            }

            $tenantId = Tenant::create($createData);

            // Set trial_ends_at
            if ($trialEndsAt) {
                try {
                    Database::update('tenants', ['trial_ends_at' => $trialEndsAt, 'status' => 'trial'], 'id = ?', [$tenantId]);
                } catch (\Throwable $e) {}
            }

            // Create license
            $expiresAt = $this->input('expires_at') ?: null;
            if ($trialEnabled && !$expiresAt) {
                $expiresAt = $trialEndsAt;
            }

            try {
                Database::insert('licenses', [
                    'license_key' => generateLicenseKey(),
                    'plan_id' => (int)$data['plan_id'],
                    'tenant_id' => $tenantId,
                    'type' => 'client',
                    'status' => 'active',
                    'starts_at' => date('Y-m-d'),
                    'expires_at' => $expiresAt,
                    'issued_by_tenant' => Auth::tenantId(),
                    'notes' => $trialEnabled ? "Trial de {$trialDays} dias" : null,
                ]);
                Tenant::incrementUsedLicenses(Auth::tenantId());
            } catch (\Throwable $e) {}

            $msg = 'Cliente criado com sucesso!';
            if ($trialEnabled) {
                $msg .= " Trial de {$trialDays} dias ativo (expira em " . date('d/m/Y', strtotime($trialEndsAt)) . ").";
            }

            $this->redirect('/partner/clients', $msg);
        } catch (\Exception $e) {
            $_SESSION['flash'] = ['message' => 'Erro: ' . $e->getMessage(), 'type' => 'danger'];
            $this->redirect('/partner/clients/create');
        }
    }

    public function show(string $id): void
    {
        Auth::requireRole('superadmin', 'partner_admin');

        $client = Database::fetch(
            "SELECT t.*, p.name as plan_name
             FROM tenants t LEFT JOIN plans p ON t.plan_id = p.id
             WHERE t.id = ? AND t.parent_id = ?",
            [(int)$id, Auth::tenantId()]
        );

        if (!$client) {
            $this->redirect('/partner/clients', 'Cliente não encontrado.', 'danger');
            return;
        }

        $users = Database::fetchAll("SELECT * FROM users WHERE tenant_id = ? ORDER BY name", [(int)$id]);
        $license = Database::fetch(
            "SELECT * FROM licenses WHERE tenant_id = ? ORDER BY created_at DESC LIMIT 1",
            [(int)$id]
        );
        $ticketCount = Database::count('tickets', 'tenant_id = ?', [(int)$id]);

        $this->view('partner/clients/show', compact('client', 'users', 'license', 'ticketCount'));
    }

    public function toggleStatus(string $id): void
    {
        Auth::requireRole('superadmin', 'partner_admin');

        $client = Database::fetch(
            "SELECT * FROM tenants WHERE id = ? AND parent_id = ?",
            [(int)$id, Auth::tenantId()]
        );
        if (!$client) {
            $this->redirect('/partner/clients', 'Cliente não encontrado.', 'danger');
            return;
        }

        $newStatus = $this->input('status', 'active');
        Database::update('tenants', ['status' => $newStatus], 'id = ?', [(int)$id]);

        // Also update license
        $licStatus = $newStatus === 'active' ? 'active' : 'suspended';
        try {
            Database::query(
                "UPDATE licenses SET status = ? WHERE tenant_id = ? AND status IN ('active','suspended')",
                [$licStatus, (int)$id]
            );
        } catch (\Throwable $e) {}

        $this->redirect('/partner/clients', 'Status atualizado.');
    }

    public function extendTrial(string $id): void
    {
        Auth::requireRole('superadmin', 'partner_admin');

        $client = Database::fetch(
            "SELECT * FROM tenants WHERE id = ? AND parent_id = ?",
            [(int)$id, Auth::tenantId()]
        );
        if (!$client) {
            $this->redirect('/partner/clients', 'Cliente não encontrado.', 'danger');
            return;
        }

        $days = (int)($this->input('days') ?: 7);
        $baseDate = ($client->trial_ends_at && strtotime($client->trial_ends_at) > time())
            ? $client->trial_ends_at
            : date('Y-m-d');
        $newExpiry = date('Y-m-d', strtotime("+{$days} days", strtotime($baseDate)));

        Database::update('tenants', [
            'trial_ends_at' => $newExpiry,
            'status' => 'trial',
        ], 'id = ?', [(int)$id]);

        // Update license too
        try {
            Database::query(
                "UPDATE licenses SET expires_at = ? WHERE tenant_id = ? ORDER BY created_at DESC LIMIT 1",
                [$newExpiry, (int)$id]
            );
        } catch (\Throwable $e) {}

        $this->redirect('/partner/clients', "Trial estendido até " . date('d/m/Y', strtotime($newExpiry)));
    }

    public function activate(string $id): void
    {
        Auth::requireRole('superadmin', 'partner_admin');

        $client = Database::fetch(
            "SELECT * FROM tenants WHERE id = ? AND parent_id = ?",
            [(int)$id, Auth::tenantId()]
        );
        if (!$client) {
            $this->redirect('/partner/clients', 'Cliente não encontrado.', 'danger');
            return;
        }

        $expiresAt = $this->input('expires_at') ?: null;

        Database::update('tenants', [
            'status' => 'active',
            'trial_ends_at' => null,
        ], 'id = ?', [(int)$id]);

        // Update license
        try {
            Database::query(
                "UPDATE licenses SET expires_at = ?, status = 'active' WHERE tenant_id = ? ORDER BY created_at DESC LIMIT 1",
                [$expiresAt, (int)$id]
            );
        } catch (\Throwable $e) {}

        $this->redirect('/partner/clients', 'Cliente ativado com sucesso!');
    }

    public function resetPassword(string $id): void
    {
        Auth::requireRole('superadmin', 'partner_admin');

        // Verify client belongs to this partner
        $client = Database::fetch(
            "SELECT * FROM tenants WHERE id = ? AND parent_id = ?",
            [(int)$id, Auth::tenantId()]
        );
        if (!$client) {
            $this->redirect('/partner/clients', 'Cliente não encontrado.', 'danger');
            return;
        }

        $userId = (int)$this->input('user_id');
        $newPassword = $this->input('new_password');

        if (!$userId || !$newPassword || strlen($newPassword) < 6) {
            $this->redirect("/partner/clients/{$id}", 'Senha deve ter no mínimo 6 caracteres.', 'danger');
            return;
        }

        // Verify user belongs to this tenant
        $user = Database::fetch("SELECT * FROM users WHERE id = ? AND tenant_id = ?", [$userId, (int)$id]);
        if (!$user) {
            $this->redirect("/partner/clients/{$id}", 'Usuário não encontrado.', 'danger');
            return;
        }

        Database::update('users', [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ], 'id = ?', [$userId]);

        $this->redirect("/partner/clients/{$id}", "Senha de {$user->name} redefinida com sucesso!");
    }

    public function delete(string $id): void
    {
        Auth::requireRole('superadmin', 'partner_admin');

        $client = Database::fetch(
            "SELECT * FROM tenants WHERE id = ? AND parent_id = ?",
            [(int)$id, Auth::tenantId()]
        );
        if (!$client) {
            $this->redirect('/partner/clients', 'Cliente não encontrado.', 'danger');
            return;
        }

        $clientName = $client->name;

        try {
            // Delete in order: tickets replies, tickets, users, branding, licenses, departments, tenant
            $tables = [
                "DELETE FROM ticket_replies WHERE ticket_id IN (SELECT id FROM tickets WHERE tenant_id = ?)",
                "DELETE FROM tickets WHERE tenant_id = ?",
                "DELETE FROM users WHERE tenant_id = ?",
                "DELETE FROM tenant_branding WHERE tenant_id = ?",
                "DELETE FROM departments WHERE tenant_id = ?",
                "DELETE FROM categories WHERE tenant_id = ?",
            ];

            foreach ($tables as $sql) {
                try { Database::query($sql, [(int)$id]); } catch (\Throwable $e) {}
            }

            // Delete licenses
            try { Database::query("DELETE FROM licenses WHERE tenant_id = ?", [(int)$id]); } catch (\Throwable $e) {}

            // Delete tenant
            Database::query("DELETE FROM tenants WHERE id = ? AND parent_id = ?", [(int)$id, Auth::tenantId()]);

            // Recalculate used_licenses from remaining active licenses
            Tenant::recalculateLicenses(Auth::tenantId());

            $this->redirect('/partner/clients', "Cliente \"{$clientName}\" excluído com sucesso.");
        } catch (\Throwable $e) {
            $this->redirect('/partner/clients', 'Erro ao excluir: ' . $e->getMessage(), 'danger');
        }
    }
}
