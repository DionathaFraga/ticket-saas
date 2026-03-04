<?php
namespace Controllers\Admin;

use Core\{Controller, Auth, Database, Tenant};

class PartnerController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('superadmin');

        $partners = Database::fetchAll(
            "SELECT t.*, p.name as plan_name,
                    (SELECT COUNT(*) FROM tenants st WHERE st.parent_id = t.id) as sub_tenant_count,
                    (SELECT COUNT(*) FROM licenses l WHERE l.issued_by_tenant = t.id AND l.status = 'active') as license_count
             FROM tenants t
             LEFT JOIN plans p ON t.plan_id = p.id
             WHERE t.type = 'partner'
             ORDER BY t.name"
        );

        $this->view('admin/partners/index', compact('partners'));
    }

    public function create(): void
    {
        Auth::requireRole('superadmin');
        $plans = Database::fetchAll("SELECT * FROM plans WHERE slug IN ('partner','enterprise') ORDER BY price_monthly");
        if (empty($plans)) {
            $plans = Database::fetchAll("SELECT * FROM plans ORDER BY price_monthly");
        }
        $this->view('admin/partners/form', ['partner' => null, 'plans' => $plans]);
    }

    public function store(): void
    {
        Auth::requireRole('superadmin');

        $data = $this->validate([
            'name' => 'required|min:3',
            'admin_email' => 'required|email',
            'admin_name' => 'required|min:3',
            'admin_password' => 'required|min:6',
            'plan_id' => 'required',
            'subdomain' => 'required|min:3',
        ]);

        $subdomain = strtolower(preg_replace('/[^a-z0-9\-]/', '', $data['subdomain']));
        $domain = $subdomain . '.helpboot.com.br';
        $maxLicenses = (int)($this->input('max_licenses') ?: 10);

        // Check if subdomain already taken
        $existing = Database::fetch("SELECT id FROM tenants WHERE domain = ?", [$domain]);
        if ($existing) {
            $_SESSION['flash'] = ['message' => 'Erro: Subdomínio já está em uso.', 'type' => 'danger'];
            $this->redirect('/admin/partners/create');
            return;
        }

        try {
            $tenantId = Tenant::create([
                'name' => $data['name'],
                'type' => 'partner',
                'parent_id' => Auth::tenantId(),
                'plan_id' => (int)$data['plan_id'],
                'domain' => $domain,
                'max_licenses' => $maxLicenses,
                'admin_name' => $data['admin_name'],
                'admin_email' => $data['admin_email'],
                'admin_password' => $data['admin_password'],
                'primary_color' => $this->input('primary_color', '#DC3545'),
            ]);

            // Create license for the partner itself
            try {
                Database::insert('licenses', [
                    'license_key' => generateLicenseKey(),
                    'plan_id' => (int)$data['plan_id'],
                    'tenant_id' => $tenantId,
                    'type' => 'partner',
                    'status' => 'active',
                    'starts_at' => date('Y-m-d'),
                    'expires_at' => $this->input('expires_at') ?: null,
                    'issued_by_tenant' => Auth::tenantId(),
                ]);
            } catch (\Throwable $e) {}

            $this->redirect('/admin/partners', 'Parceiro criado com sucesso! Subdomínio: ' . $domain);
        } catch (\Exception $e) {
            $_SESSION['flash'] = ['message' => 'Erro: ' . $e->getMessage(), 'type' => 'danger'];
            $this->redirect('/admin/partners/create');
        }
    }

    public function show(string $id): void
    {
        Auth::requireRole('superadmin');

        $partner = Database::fetch(
            "SELECT t.*, p.name as plan_name FROM tenants t LEFT JOIN plans p ON t.plan_id = p.id WHERE t.id = ?",
            [(int)$id]
        );

        if (!$partner) $this->redirect('/admin/partners', 'Parceiro não encontrado.', 'danger');

        $subTenants = Tenant::getSubTenants((int)$id);
        $licenses = Database::fetchAll(
            "SELECT l.*, p.name as plan_name, t.name as tenant_name
             FROM licenses l
             LEFT JOIN plans p ON l.plan_id = p.id
             LEFT JOIN tenants t ON l.tenant_id = t.id
             WHERE l.issued_by_tenant = ? OR l.tenant_id = ?
             ORDER BY l.created_at DESC",
            [(int)$id, (int)$id]
        );
        $partnerBranding = Database::fetch("SELECT * FROM tenant_branding WHERE tenant_id = ?", [(int)$id]);
        $users = Database::fetchAll("SELECT * FROM users WHERE tenant_id = ? ORDER BY name", [(int)$id]);

        $this->view('admin/partners/show', compact('partner', 'subTenants', 'licenses', 'partnerBranding', 'users'));
    }

    public function edit(string $id): void
    {
        Auth::requireRole('superadmin');

        $partner = Database::fetch("SELECT * FROM tenants WHERE id = ?", [(int)$id]);
        if (!$partner) { $this->redirect('/admin/partners', 'Parceiro não encontrado.', 'danger'); return; }

        $plans = Database::fetchAll("SELECT * FROM plans ORDER BY price_monthly");
        $partnerBranding = Database::fetch("SELECT * FROM tenant_branding WHERE tenant_id = ?", [(int)$id]);
        if (!$partnerBranding) {
            $partnerBranding = (object)['primary_color' => '#DC3545', 'company_name' => $partner->name];
        }
        $license = Database::fetch("SELECT * FROM licenses WHERE tenant_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1", [(int)$id]);
        if (!$license) {
            $license = (object)['expires_at' => null];
        }

        $this->view('admin/partners/edit', compact('partner', 'plans', 'partnerBranding', 'license'));
    }

    public function update(string $id): void
    {
        Auth::requireRole('superadmin');

        $partner = Database::fetch("SELECT * FROM tenants WHERE id = ?", [(int)$id]);
        if (!$partner) { $this->redirect('/admin/partners', 'Parceiro não encontrado.', 'danger'); return; }

        try {
            // Ensure required columns exist
            Tenant::ensurePartnerColumns();

            $subdomain = strtolower(preg_replace('/[^a-z0-9\-]/', '', $this->input('subdomain', '')));
            $domain = $subdomain ? $subdomain . '.helpboot.com.br' : ($partner->domain ?? null);

            // Check subdomain uniqueness
            if ($domain && $domain !== ($partner->domain ?? '')) {
                $existing = Database::fetch("SELECT id FROM tenants WHERE domain = ? AND id != ?", [$domain, (int)$id]);
                if ($existing) {
                    $_SESSION['flash'] = ['message' => 'Subdomínio já em uso.', 'type' => 'danger'];
                    $this->redirect("/admin/partners/{$id}/edit");
                    return;
                }
            }

            $tenantData = [
                'name' => $this->input('name', $partner->name),
                'plan_id' => (int)$this->input('plan_id', $partner->plan_id ?? 1),
                'status' => $this->input('status', $partner->status ?? 'active'),
            ];

            // Only include domain if column exists and has value
            if ($domain) {
                $tenantData['domain'] = $domain;
            }

            $maxLic = $this->input('max_licenses');
            if ($maxLic !== null) {
                $tenantData['max_licenses'] = (int)$maxLic;
            }

            Database::update('tenants', $tenantData, 'id = ?', [(int)$id]);

            // Update branding
            $brandingData = [];
            if ($this->input('primary_color')) $brandingData['primary_color'] = $this->input('primary_color');
            if ($this->input('company_name')) $brandingData['company_name'] = $this->input('company_name');
            if (!empty($brandingData)) {
                $exists = Database::fetch("SELECT id FROM tenant_branding WHERE tenant_id = ?", [(int)$id]);
                if ($exists) {
                    Database::update('tenant_branding', $brandingData, 'tenant_id = ?', [(int)$id]);
                } else {
                    $brandingData['tenant_id'] = (int)$id;
                    Database::insert('tenant_branding', $brandingData);
                }
            }

            // Update license expiry
            $expiresAt = $this->input('expires_at') ?: null;
            $license = Database::fetch("SELECT id FROM licenses WHERE tenant_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1", [(int)$id]);
            if ($license) {
                Database::update('licenses', ['expires_at' => $expiresAt], 'id = ?', [$license->id]);
            }

            $this->redirect("/admin/partners/{$id}", 'Parceiro atualizado com sucesso!');
        } catch (\Throwable $e) {
            $_SESSION['flash'] = ['message' => 'Erro ao salvar: ' . $e->getMessage(), 'type' => 'danger'];
            $this->redirect("/admin/partners/{$id}/edit");
        }
    }

    public function updateStatus(string $id): void
    {
        Auth::requireRole('superadmin');
        $status = $this->input('status', 'active');
        Database::update('tenants', ['status' => $status], 'id = ?', [(int)$id]);
        $this->redirect("/admin/partners/{$id}", 'Status atualizado.');
    }

    public function updateLicenses(string $id): void
    {
        Auth::requireRole('superadmin');
        $maxLicenses = (int)$this->input('max_licenses', 0);
        Database::update('tenants', ['max_licenses' => $maxLicenses], 'id = ?', [(int)$id]);
        Tenant::recalculateLicenses((int)$id);
        $this->redirect("/admin/partners/{$id}", "Limite atualizado para {$maxLicenses} licenças.");
    }
}
