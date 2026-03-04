<?php
namespace Controllers\Admin;

use Core\{Controller, Auth, Database};

class LicenseController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('superadmin', 'partner_admin');
        $tid = Auth::tenantId();

        if (Auth::isSuperAdmin()) {
            $licenses = Database::fetchAll(
                "SELECT l.*, p.name as plan_name, t.name as tenant_name, t.type as tenant_type,
                        it.name as issuer_name
                 FROM licenses l
                 LEFT JOIN plans p ON l.plan_id = p.id
                 LEFT JOIN tenants t ON l.tenant_id = t.id
                 LEFT JOIN tenants it ON l.issued_by_tenant = it.id
                 ORDER BY l.created_at DESC"
            );
        } else {
            $licenses = Database::fetchAll(
                "SELECT l.*, p.name as plan_name, t.name as tenant_name
                 FROM licenses l
                 LEFT JOIN plans p ON l.plan_id = p.id
                 LEFT JOIN tenants t ON l.tenant_id = t.id
                 WHERE l.issued_by_tenant = ?
                 ORDER BY l.created_at DESC",
                [$tid]
            );
        }

        $stats = [
            'active' => count(array_filter($licenses, fn($l) => $l->status === 'active')),
            'suspended' => count(array_filter($licenses, fn($l) => $l->status === 'suspended')),
            'expired' => count(array_filter($licenses, fn($l) => $l->status === 'expired')),
            'total' => count($licenses),
        ];

        $this->view('admin/licenses/index', compact('licenses', 'stats'));
    }

    public function create(): void
    {
        Auth::requireRole('superadmin', 'partner_admin');

        // Check quota for partner_admin
        $canCreate = true;
        $usage = null;
        if (!Auth::isSuperAdmin()) {
            $canCreate = \Core\Tenant::canCreateLicense(Auth::tenantId());
            $usage = \Core\Tenant::licenseUsage(Auth::tenantId());
        }

        $plans = Database::fetchAll("SELECT * FROM plans WHERE is_active = 1 ORDER BY price_monthly");

        if (Auth::isSuperAdmin()) {
            $tenants = Database::fetchAll("SELECT * FROM tenants WHERE status = 'active' ORDER BY name");
        } else {
            $tenants = \Core\Tenant::getSubTenants(Auth::tenantId());
        }

        $this->view('admin/licenses/form', compact('plans', 'tenants', 'canCreate', 'usage'));
    }

    public function store(): void
    {
        Auth::requireRole('superadmin', 'partner_admin');

        $data = $this->validate([
            'plan_id' => 'required',
            'type' => 'required',
            'starts_at' => 'required',
        ]);

        // Check license quota for partner_admin
        if (!Auth::isSuperAdmin()) {
            if (!\Core\Tenant::canCreateLicense(Auth::tenantId())) {
                $usage = \Core\Tenant::licenseUsage(Auth::tenantId());
                $_SESSION['flash'] = [
                    'message' => "Limite de licenças atingido ({$usage['used']}/{$usage['max']}). Entre em contato com o administrador para adquirir mais licenças.",
                    'type' => 'danger'
                ];
                $this->redirect('/admin/licenses');
                return;
            }
        }

        $licenseKey = generateLicenseKey();

        Database::insert('licenses', [
            'license_key' => $licenseKey,
            'plan_id' => (int)$data['plan_id'],
            'tenant_id' => $this->input('tenant_id') ?: null,
            'type' => $data['type'],
            'status' => 'active',
            'starts_at' => $data['starts_at'],
            'expires_at' => $this->input('expires_at') ?: null,
            'issued_by_tenant' => Auth::tenantId(),
            'notes' => $this->input('notes'),
        ]);

        // Update used_licenses counter
        \Core\Tenant::incrementUsedLicenses(Auth::tenantId());

        // If tenant assigned, update their plan
        if ($this->input('tenant_id')) {
            Database::update('tenants', ['plan_id' => (int)$data['plan_id']], 'id = ?', [(int)$this->input('tenant_id')]);
        }

        $this->redirect('/admin/licenses', "Licença criada: {$licenseKey}");
    }

    public function toggle(string $id): void
    {
        Auth::requireRole('superadmin', 'partner_admin');

        $license = Database::fetch("SELECT * FROM licenses WHERE id = ?", [(int)$id]);
        if (!$license) $this->redirect('/admin/licenses', 'Licença não encontrada.', 'danger');

        $newStatus = $license->status === 'active' ? 'suspended' : 'active';
        Database::update('licenses', ['status' => $newStatus], 'id = ?', [(int)$id]);

        // Also update tenant status
        if ($license->tenant_id) {
            $tenantStatus = $newStatus === 'active' ? 'active' : 'suspended';
            Database::update('tenants', ['status' => $tenantStatus], 'id = ?', [$license->tenant_id]);
        }

        $this->redirect('/admin/licenses', 'Status da licença atualizado.');
    }
}
