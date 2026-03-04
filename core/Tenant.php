<?php
namespace Core;

class Tenant
{
    private static ?object $current = null;
    private static ?object $branding = null;
    private static ?object $domainTenant = null;

    /**
     * Resolve tenant by subdomain/domain from HTTP_HOST
     * Called early in boot before login
     */
    public static function resolveByDomain(): ?object
    {
        if (self::$domainTenant !== null) return self::$domainTenant ?: null;

        $host = $_SERVER['HTTP_HOST'] ?? '';
        $host = strtolower(preg_replace('/:\d+$/', '', $host)); // strip port

        if (!$host || $host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP)) {
            self::$domainTenant = false;
            return null;
        }

        // Look for exact domain match
        try {
            $tenant = Database::fetch(
                "SELECT t.*, tb.company_name, tb.logo_url, tb.primary_color, tb.favicon_url
                 FROM tenants t
                 LEFT JOIN tenant_branding tb ON tb.tenant_id = t.id
                 WHERE t.domain = ? AND t.status IN ('active','trial')",
                [$host]
            );
            if ($tenant) {
                self::$domainTenant = $tenant;
                return $tenant;
            }
        } catch (\Throwable $e) {}

        self::$domainTenant = false;
        return null;
    }

    /**
     * Get domain tenant (set by resolveByDomain)
     */
    public static function domainTenant(): ?object
    {
        return self::$domainTenant ?: null;
    }

    public static function current(): ?object
    {
        if (self::$current === null && Auth::tenantId()) {
            self::$current = Database::fetch("SELECT * FROM tenants WHERE id = ?", [Auth::tenantId()]);
        }
        return self::$current;
    }

    public static function branding(): object
    {
        if (self::$branding === null) {
            // If accessed via subdomain and not logged in, use domain tenant branding
            $domainTenant = self::domainTenant();
            $tenantId = Auth::tenantId() ?: ($domainTenant ? $domainTenant->id : 1);
            
            self::$branding = Database::fetch(
                "SELECT * FROM tenant_branding WHERE tenant_id = ?", [$tenantId]
            );

            // If tenant has a parent, inherit any missing branding fields from parent
            if (self::$branding) {
                try {
                    $tenant = Database::fetch("SELECT parent_id FROM tenants WHERE id = ?", [$tenantId]);
                    if ($tenant && !empty($tenant->parent_id)) {
                        $parentBranding = Database::fetch(
                            "SELECT * FROM tenant_branding WHERE tenant_id = ?",
                            [$tenant->parent_id]
                        );
                        if ($parentBranding) {
                            $inheritFields = ['logo_url','favicon_url','primary_color','secondary_color','accent_color',
                                'sidebar_bg','sidebar_text','sidebar_active_bg','sidebar_active_text',
                                'header_bg','button_bg','button_text','font_family','border_radius'];
                            foreach ($inheritFields as $field) {
                                if (empty(self::$branding->$field) && !empty($parentBranding->$field)) {
                                    self::$branding->$field = $parentBranding->$field;
                                }
                            }
                        }
                    }
                } catch (\Throwable $e) {}
            }

            if (!self::$branding) {
                self::$branding = (object)[
                    'company_name' => 'TicketSaaS',
                    'logo_url' => null,
                    'primary_color' => '#DC3545',
                    'secondary_color' => '#6C757D',
                    'accent_color' => '#28A745',
                    'sidebar_bg' => '#FFFFFF',
                    'sidebar_text' => '#333333',
                    'sidebar_active_bg' => '#DC3545',
                    'sidebar_active_text' => '#FFFFFF',
                    'header_bg' => '#FFFFFF',
                    'button_bg' => '#DC3545',
                    'button_text' => '#FFFFFF',
                    'font_family' => 'Inter, sans-serif',
                    'border_radius' => '8px',
                    'custom_css' => '',
                    'favicon_url' => null,
                ];
            }
        }
        return self::$branding;
    }

    public static function cssVariables(): string
    {
        $b = self::branding();
        return "
        :root {
            --primary: {$b->primary_color};
            --secondary: {$b->secondary_color};
            --accent: {$b->accent_color};
            --sidebar-bg: {$b->sidebar_bg};
            --sidebar-text: {$b->sidebar_text};
            --sidebar-active-bg: {$b->sidebar_active_bg};
            --sidebar-active-text: {$b->sidebar_active_text};
            --header-bg: {$b->header_bg};
            --btn-bg: {$b->button_bg};
            --btn-text: {$b->button_text};
            --font: {$b->font_family};
            --radius: {$b->border_radius};
        }";
    }

    public static function logo(): string
    {
        $b = self::branding();
        if ($b->logo_url) {
            return '<img src="' . htmlspecialchars($b->logo_url) . '" alt="' . htmlspecialchars($b->company_name ?? 'Logo') . '" class="logo-img" style="max-height:32px;max-width:160px;width:auto;height:auto;object-fit:contain">';
        }
        return '<span class="logo-text">' . htmlspecialchars($b->company_name ?? 'TicketSaaS') . '</span>';
    }

    public static function name(): string
    {
        $b = self::branding();
        return $b->company_name ?? 'TicketSaaS';
    }

    /**
     * Scope query by current tenant
     */
    public static function scopeWhere(): string
    {
        $tenantId = Auth::tenantId();
        if (Auth::isSuperAdmin()) {
            return "1=1"; // Superadmin sees everything
        }
        return "tenant_id = " . intval($tenantId);
    }

    public static function scopeParam(): array
    {
        if (Auth::isSuperAdmin()) {
            return [];
        }
        return [Auth::tenantId()];
    }

    /**
     * Get sub-tenants for a partner
     */
    public static function getSubTenants(int $parentId): array
    {
        return Database::fetchAll(
            "SELECT t.*, p.name as plan_name, l.status as license_status, l.expires_at 
             FROM tenants t 
             LEFT JOIN plans p ON t.plan_id = p.id
             LEFT JOIN licenses l ON l.tenant_id = t.id AND l.status = 'active'
             WHERE t.parent_id = ? ORDER BY t.name",
            [$parentId]
        );
    }

    /**
     * Check if a column exists in a table
     */
    private static function columnExists(string $table, string $column): bool
    {
        try {
            $result = Database::fetch(
                "SELECT COUNT(*) as cnt FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?",
                [$table, $column]
            );
            return $result && (int)$result->cnt > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Auto-create missing columns needed by the partner system
     */
    public static function ensurePartnerColumns(): void
    {
        try {
            if (!self::columnExists('tenants', 'max_licenses')) {
                Database::query("ALTER TABLE `tenants` ADD COLUMN `max_licenses` INT UNSIGNED DEFAULT 0 AFTER `plan_id`");
            }
            if (!self::columnExists('tenants', 'used_licenses')) {
                Database::query("ALTER TABLE `tenants` ADD COLUMN `used_licenses` INT UNSIGNED DEFAULT 0 AFTER `max_licenses`");
            }
            if (!self::columnExists('tenants', 'domain')) {
                Database::query("ALTER TABLE `tenants` ADD COLUMN `domain` VARCHAR(255) DEFAULT NULL AFTER `slug`");
            }
        } catch (\Throwable $e) {
            // Log but don't fail
        }
    }

    /**
     * Create a new tenant (by partner or admin)
     */
    public static function create(array $data): int
    {
        // Ensure required columns exist
        self::ensurePartnerColumns();

        Database::beginTransaction();
        try {
            $slug = self::generateSlug($data['name']);
            
            $tenantData = [
                'name' => $data['name'],
                'slug' => $slug,
                'type' => $data['type'] ?? 'client',
                'status' => $data['status'] ?? 'active',
            ];
            
            if (!empty($data['parent_id'])) {
                $tenantData['parent_id'] = (int)$data['parent_id'];
            }
            if (!empty($data['plan_id'])) {
                $tenantData['plan_id'] = (int)$data['plan_id'];
            }
            if (!empty($data['domain'])) {
                $tenantData['domain'] = $data['domain'];
            }
            if (isset($data['max_licenses']) && self::columnExists('tenants', 'max_licenses')) {
                $tenantData['max_licenses'] = (int)$data['max_licenses'];
            }

            $tenantId = Database::insert('tenants', $tenantData);

            if (!$tenantId) {
                throw new \Exception('Falha no INSERT do tenant (ID retornado: 0)');
            }

            // Create default branding - inherit from parent if exists
            try {
                $brandingData = [
                    'tenant_id' => $tenantId,
                    'company_name' => $data['name'],
                    'primary_color' => $data['primary_color'] ?? '#DC3545',
                ];

                // If child tenant, copy parent's branding
                if (!empty($data['parent_id'])) {
                    $parentBranding = Database::fetch(
                        "SELECT * FROM tenant_branding WHERE tenant_id = ?",
                        [(int)$data['parent_id']]
                    );
                    if ($parentBranding) {
                        $brandingData = [
                            'tenant_id' => $tenantId,
                            'company_name' => $data['name'],
                            'primary_color' => $parentBranding->primary_color ?? '#DC3545',
                            'secondary_color' => $parentBranding->secondary_color ?? '#6C757D',
                            'accent_color' => $parentBranding->accent_color ?? '#28A745',
                            'sidebar_bg' => $parentBranding->sidebar_bg ?? '#FFFFFF',
                            'sidebar_text' => $parentBranding->sidebar_text ?? '#333333',
                            'sidebar_active_bg' => $parentBranding->sidebar_active_bg ?? '#DC3545',
                            'sidebar_active_text' => $parentBranding->sidebar_active_text ?? '#FFFFFF',
                            'header_bg' => $parentBranding->header_bg ?? '#FFFFFF',
                            'button_bg' => $parentBranding->button_bg ?? '#DC3545',
                            'button_text' => $parentBranding->button_text ?? '#FFFFFF',
                            'font_family' => $parentBranding->font_family ?? 'Inter, sans-serif',
                            'border_radius' => $parentBranding->border_radius ?? '8px',
                            'logo_url' => $parentBranding->logo_url ?? null,
                            'favicon_url' => $parentBranding->favicon_url ?? null,
                        ];
                    }
                }

                Database::insert('tenant_branding', $brandingData);
            } catch (\Throwable $e) {
                // Not critical
            }

            // Create admin user
            if (!empty($data['admin_email'])) {
                Database::insert('users', [
                    'tenant_id' => $tenantId,
                    'name' => $data['admin_name'] ?? 'Admin',
                    'email' => $data['admin_email'],
                    'password' => password_hash($data['admin_password'] ?? 'changeme123', PASSWORD_DEFAULT),
                    'role' => ($data['type'] ?? 'client') === 'partner' ? 'partner_admin' : 'admin',
                    'is_active' => 1,
                ]);
            }

            // Default departments
            foreach (['Suporte', 'Comercial'] as $dept) {
                try {
                    Database::insert('departments', ['tenant_id' => $tenantId, 'name' => $dept]);
                } catch (\Throwable $e) {}
            }

            Database::commit();
            return $tenantId;
        } catch (\Exception $e) {
            try { Database::rollback(); } catch (\Throwable $re) {}
            throw new \Exception('Erro ao criar parceiro: ' . $e->getMessage());
        }
    }

    private static function generateSlug(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        $base = $slug;
        $i = 1;
        while (Database::fetch("SELECT id FROM tenants WHERE slug = ?", [$slug])) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    /**
     * Check if a tenant has an active license
     */
    public static function hasActiveLicense(int $tenantId): bool
    {
        try {
            // Check tenant status and trial
            $tenant = Database::fetch("SELECT status, trial_ends_at FROM tenants WHERE id = ?", [$tenantId]);
            if (!$tenant) return false;

            // If tenant is in trial, check if trial has expired
            if ($tenant->status === 'trial') {
                if (!empty($tenant->trial_ends_at) && strtotime($tenant->trial_ends_at) < time()) {
                    return false; // Trial expired
                }
                return true; // Trial still active
            }

            // If suspended or expired, deny
            if (in_array($tenant->status, ['suspended', 'expired'])) {
                return false;
            }

            // Check active license
            $license = Database::fetch(
                "SELECT id FROM licenses WHERE tenant_id = ? AND status = 'active' AND (expires_at IS NULL OR expires_at >= CURDATE()) LIMIT 1",
                [$tenantId]
            );
            return !empty($license);
        } catch (\Throwable $e) {
            return true; // If table doesn't exist, allow access
        }
    }

    /**
     * Check if a partner can create more sub-tenants (license quota)
     */
    public static function canCreateLicense(int $partnerTenantId): bool
    {
        try {
            $partner = Database::fetch("SELECT max_licenses FROM tenants WHERE id = ?", [$partnerTenantId]);
            if (!$partner) return false;
            if ((int)$partner->max_licenses === 0) return true; // 0 = unlimited

            // Count actual active licenses (consistent with licenseUsage)
            $used = Database::fetch(
                "SELECT COUNT(*) as cnt FROM licenses WHERE issued_by_tenant = ? AND status = 'active'",
                [$partnerTenantId]
            );
            return (int)($used->cnt ?? 0) < (int)$partner->max_licenses;
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * Get license usage for a partner
     */
    public static function licenseUsage(int $partnerTenantId): array
    {
        try {
            $partner = Database::fetch("SELECT max_licenses FROM tenants WHERE id = ?", [$partnerTenantId]);
            $used = Database::fetch(
                "SELECT COUNT(*) as cnt FROM licenses WHERE issued_by_tenant = ? AND status = 'active'",
                [$partnerTenantId]
            );
            $max = (int)($partner->max_licenses ?? 0);
            $usedCount = (int)($used->cnt ?? 0);
            return [
                'max' => $max,
                'used' => $usedCount,
                'available' => $max === 0 ? 999 : max(0, $max - $usedCount), // 0 = unlimited
            ];
        } catch (\Throwable $e) {
            return ['max' => 0, 'used' => 0, 'available' => 999];
        }
    }

    /**
     * Increment used license count
     */
    public static function incrementUsedLicenses(int $partnerTenantId): void
    {
        try {
            Database::query("UPDATE tenants SET used_licenses = used_licenses + 1 WHERE id = ?", [$partnerTenantId]);
        } catch (\Throwable $e) {}
    }

    /**
     * Recalculate used_licenses from actual active licenses
     */
    public static function recalculateLicenses(int $partnerTenantId): void
    {
        try {
            $count = Database::fetch(
                "SELECT COUNT(*) as cnt FROM licenses WHERE issued_by_tenant = ? AND status = 'active'",
                [$partnerTenantId]
            );
            Database::update('tenants', ['used_licenses' => (int)($count->cnt ?? 0)], 'id = ?', [$partnerTenantId]);
        } catch (\Throwable $e) {}
    }
}
