<?php
namespace Controllers\Admin;

use Core\{Controller, Auth, Database, StorageManager};

class BrandingController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $branding = Database::fetch("SELECT * FROM tenant_branding WHERE tenant_id = ?", [Auth::tenantId()]);
        $this->view('admin/branding/index', compact('branding'));
    }

    public function update(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $uploadErrors = [];

        $data = [
            'company_name' => $this->input('company_name'),
            'primary_color' => $this->input('primary_color', '#DC3545'),
            'secondary_color' => $this->input('secondary_color', '#6C757D'),
            'accent_color' => $this->input('accent_color', '#28A745'),
            'sidebar_bg' => $this->input('sidebar_bg', '#FFFFFF'),
            'sidebar_text' => $this->input('sidebar_text', '#333333'),
            'sidebar_active_bg' => $this->input('sidebar_active_bg', '#DC3545'),
            'sidebar_active_text' => $this->input('sidebar_active_text', '#FFFFFF'),
            'header_bg' => $this->input('header_bg', '#FFFFFF'),
            'button_bg' => $this->input('button_bg', '#DC3545'),
            'button_text' => $this->input('button_text', '#FFFFFF'),
            'font_family' => $this->input('font_family', 'Inter, sans-serif'),
            'border_radius' => $this->input('border_radius', '8px'),
            'custom_css' => $this->input('custom_css'),
        ];

        // Handle logo upload via StorageManager
        if (!empty($_FILES['logo']['name'])) {
            $result = StorageManager::uploadFile(
                $_FILES['logo'],
                'public/uploads/logos',
                ['jpg','jpeg','png','gif','svg','webp'],
                5 * 1024 * 1024, // 5MB
                'logo_' . $tid . '_' . time()
            );
            if ($result['success']) {
                $data['logo_url'] = $result['path'];
            } elseif ($result['error']) {
                $uploadErrors[] = "Logo: " . $result['error'];
            }
        }

        // Handle favicon upload via StorageManager
        if (!empty($_FILES['favicon']['name'])) {
            $result = StorageManager::uploadFile(
                $_FILES['favicon'],
                'public/uploads/favicons',
                ['ico','png','svg'],
                2 * 1024 * 1024, // 2MB
                'favicon_' . $tid . '_' . time()
            );
            if ($result['success']) {
                $data['favicon_url'] = $result['path'];
            } elseif ($result['error']) {
                $uploadErrors[] = "Favicon: " . $result['error'];
            }
        }

        // Salva dados no banco (dentro de transaction)
        try {
            Database::beginTransaction();

            $exists = Database::fetch("SELECT id FROM tenant_branding WHERE tenant_id = ?", [$tid]);
            if ($exists) {
                Database::update('tenant_branding', $data, 'tenant_id = ?', [$tid]);
            } else {
                $data['tenant_id'] = $tid;
                Database::insert('tenant_branding', $data);
            }

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollback();
            StorageManager::logError('BRANDING_SAVE_FAIL', $e->getMessage());
            $this->redirect('/admin/branding', 'Erro ao salvar personalização: ' . $e->getMessage(), 'danger');
            return;
        }

        $message = 'Personalização salva com sucesso!';
        $type = 'success';
        if (!empty($uploadErrors)) {
            $message .= ' Avisos: ' . implode('; ', $uploadErrors);
            $type = 'warning';
        }

        $this->redirect('/admin/branding', $message, $type);
    }
}
