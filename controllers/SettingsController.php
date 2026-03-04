<?php
namespace Controllers;

use Core\{Controller, Auth, Database};

class SettingsController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $tenant = Database::fetch("SELECT * FROM tenants WHERE id = ?", [$tid]);
        $plan = Database::fetch("SELECT * FROM plans WHERE id = ?", [$tenant->plan_id ?? 1]);
        $this->view('settings/index', compact('tenant', 'plan'));
    }

    public function update(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $this->redirect('/settings', 'Configurações salvas!');
    }

    public function departments(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $departments = Database::fetchAll(
            "SELECT d.*, (SELECT COUNT(*) FROM department_users du WHERE du.department_id = d.id) as user_count
             FROM departments d WHERE d.tenant_id = ? ORDER BY d.sort_order, d.name",
            [Auth::tenantId()]
        );
        $this->view('settings/departments', compact('departments'));
    }

    public function departmentCreate(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $department = null;
        $allUsers = Database::fetchAll("SELECT id, name FROM users WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $allCategories = [];
        try { $allCategories = Database::fetchAll("SELECT id, name FROM categories WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]); } catch (\Throwable $e) {}
        $this->view('settings/departments_form', compact('department', 'allUsers', 'allCategories'));
    }

    public function departmentEdit(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $department = Database::fetch("SELECT * FROM departments WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$department) { $this->redirect('/settings/departments', 'Departamento não encontrado.', 'danger'); return; }
        $allUsers = Database::fetchAll("SELECT id, name FROM users WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $allCategories = [];
        try { $allCategories = Database::fetchAll("SELECT id, name FROM categories WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]); } catch (\Throwable $e) {}
        $this->view('settings/departments_form', compact('department', 'allUsers', 'allCategories'));
    }

    public function saveDepartment(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $name = trim($this->input('name', ''));
        if (!$name) {
            $_SESSION['flash'] = ['message' => 'O nome é obrigatório.', 'type' => 'danger'];
            $this->redirect('/settings/departments');
            return;
        }
        $id = $this->input('id');

        $data = [
            'name' => $name,
            'email' => $this->input('email'),
            'is_active' => $this->input('is_active') ? 1 : 0,
            'chat_initial_message' => $this->input('chat_initial_message'),
            'email_on_create_account' => $this->input('email_on_create_account') ? 1 : 0,
            'email_on_create_dept' => $this->input('email_on_create_dept') ? 1 : 0,
            'email_on_create_agents' => $this->input('email_on_create_agents') ? 1 : 0,
            'hide_for_non_clients' => $this->input('hide_for_non_clients') ? 1 : 0,
            'enable_tickets' => $this->input('enable_tickets') ? 1 : 0,
            'tickets_external_agents' => $this->input('tickets_external_agents') ? 1 : 0,
            'tickets_internal_agents' => $this->input('tickets_internal_agents') ? 1 : 0,
            'tickets_escalated_agents' => $this->input('tickets_escalated_agents') ? 1 : 0,
            'tickets_external_clients' => $this->input('tickets_external_clients') ? 1 : 0,
            'enable_chat' => $this->input('enable_chat') ? 1 : 0,
            'require_signature' => $this->input('require_signature') ? 1 : 0,
            'offline_message_mode' => $this->input('offline_message_mode', 'offline'),
            'holiday_mode' => $this->input('holiday_mode'),
            'chat_entry_type' => $this->input('chat_entry_type', 'name_email'),
            'notification_email' => $this->input('notification_email'),
            'reply_to_email' => $this->input('reply_to_email'),
            'auto_assign_mode' => $this->input('auto_assign_mode'),
            'email_on_ticket_create' => $this->input('email_on_ticket_create'),
            'email_on_ticket_reply' => $this->input('email_on_ticket_reply'),
            'email_on_ticket_status' => $this->input('email_on_ticket_status'),
            'email_on_ticket_close' => $this->input('email_on_ticket_close'),
            'email_on_ticket_cancel' => $this->input('email_on_ticket_cancel'),
            'email_on_ticket_reopen' => $this->input('email_on_ticket_reopen'),
            'approval_external' => $this->input('approval_external', 'account'),
            'approval_internal' => $this->input('approval_internal', 'account'),
            'approval_escalated' => $this->input('approval_escalated', 'account'),
            'categories' => json_encode($_POST['categories'] ?? []),
            'managers' => json_encode($_POST['managers'] ?? []),
        ];

        if ($id) {
            Database::update('departments', $data, 'id = ? AND tenant_id = ?', [(int)$id, $tid]);
        } else {
            $data['tenant_id'] = $tid;
            $id = Database::insert('departments', $data);
        }

        // Salvar atendentes vinculados
        if ($id) {
            Database::query("DELETE FROM department_users WHERE department_id = ?", [(int)$id]);
            $agents = $_POST['agents'] ?? [];
            foreach ($agents as $uid) {
                try { Database::insert('department_users', ['department_id' => (int)$id, 'user_id' => (int)$uid]); } catch (\Throwable $e) {}
            }
        }

        $this->redirect('/settings/departments', 'Departamento salvo com sucesso!');
    }

    public function departmentDelete(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        Database::query("DELETE FROM department_users WHERE department_id = ?", [(int)$id]);
        Database::query("DELETE FROM departments WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        $this->redirect('/settings/departments', 'Departamento excluído com sucesso!');
    }

    public function users(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $users = Database::fetchAll("SELECT * FROM users WHERE tenant_id = ? ORDER BY name", [Auth::tenantId()]);
        $this->view('settings/users', compact('users'));
    }

    public function saveUser(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $id = $this->input('id');

        $name = trim($this->input('name', ''));
        if (!$name) {
            $_SESSION['flash'] = ['message' => 'O nome é obrigatório.', 'type' => 'danger'];
            $this->redirect($id ? "/settings/users/{$id}/edit" : '/settings/users/create');
            return;
        }

        $userData = [
            'name' => $name,
            'is_active' => $this->input('is_active') ? 1 : 0,
            'is_admin' => $this->input('is_admin') ? 1 : 0,
            'financial_access' => $this->input('financial_access') ? 1 : 0,
            'is_trainee' => $this->input('is_trainee') ? 1 : 0,
            'chat_nickname' => $this->input('chat_nickname'),
            'chat_status' => $this->input('chat_status', 'online'),
            'email_signature' => $this->input('email_signature'),
            'permission_group_id' => $this->input('permission_group_id') ?: null,
            'language' => $this->input('language') ?: null,
        ];

        // Set role based on is_admin checkbox
        if ($this->input('is_admin')) {
            $userData['role'] = 'admin';
        }

        if ($id) {
            // Edição
            $email = $this->input('email');
            if ($email) {
                // Verificar email duplicado (exceto o próprio)
                $exists = Database::fetch("SELECT id FROM users WHERE email = ? AND tenant_id = ? AND id != ?", [$email, $tid, (int)$id]);
                if ($exists) {
                    $_SESSION['flash'] = ['message' => 'Este email já está em uso.', 'type' => 'danger'];
                    $this->redirect("/settings/users/{$id}/edit");
                    return;
                }
                $userData['email'] = $email;
            }
            if ($this->input('password')) {
                $userData['password'] = password_hash($this->input('password'), PASSWORD_DEFAULT);
            }
            Database::update('users', $userData, 'id = ? AND tenant_id = ?', [(int)$id, $tid]);
        } else {
            // Criação
            $email = trim($this->input('email', ''));
            if (!$email) {
                $_SESSION['flash'] = ['message' => 'O email é obrigatório.', 'type' => 'danger'];
                $this->redirect('/settings/users/create');
                return;
            }
            $userData['email'] = $email;

            $allowSetPassword = $this->input('allow_set_password');
            if (!$allowSetPassword) {
                $password = $this->input('password');
                if (!$password || strlen($password) < 6) {
                    $_SESSION['flash'] = ['message' => 'A senha deve ter no mínimo 6 caracteres.', 'type' => 'danger'];
                    $this->redirect('/settings/users/create');
                    return;
                }
                $userData['password'] = password_hash($password, PASSWORD_DEFAULT);
            } else {
                // Generate a temporary random password
                $userData['password'] = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
            }

            if (!isset($userData['role'])) {
                $userData['role'] = 'agent';
            }
            $userData['tenant_id'] = $tid;

            // Verificar email duplicado
            $exists = Database::fetch("SELECT id FROM users WHERE email = ? AND tenant_id = ?", [$email, $tid]);
            if ($exists) {
                $_SESSION['flash'] = ['message' => 'Este email já está em uso.', 'type' => 'danger'];
                $this->redirect('/settings/users/create');
                return;
            }

            $id = Database::insert('users', $userData);
        }

        // Salvar departamentos
        if ($id) {
            Database::query("DELETE FROM department_users WHERE user_id = ?", [(int)$id]);
            $depts = $_POST['departments'] ?? [];
            foreach ($depts as $deptId) {
                try {
                    Database::insert('department_users', [
                        'department_id' => (int)$deptId,
                        'user_id' => (int)$id,
                    ]);
                } catch (\Throwable $e) {}
            }
        }

        $this->redirect('/settings/users', 'Atendente salvo com sucesso!');
    }

    public function userCreate(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $user = null;
        $departments = Database::fetchAll("SELECT * FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [Auth::tenantId()]);
        $this->view('settings/user_form', compact('user', 'departments'));
    }

    public function userEdit(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $user = Database::fetch("SELECT * FROM users WHERE id = ? AND tenant_id = ?", [(int)$id, Auth::tenantId()]);
        if (!$user) { $this->redirect('/settings/users', 'Usuário não encontrado.', 'danger'); return; }
        $departments = Database::fetchAll("SELECT * FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [Auth::tenantId()]);
        $this->view('settings/user_form', compact('user', 'departments'));
    }

    public function userPassword(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $userId = (int)$this->input('user_id');
        $newPassword = $this->input('new_password');
        $confirmPassword = $this->input('confirm_password');

        $user = Database::fetch("SELECT id, name FROM users WHERE id = ? AND tenant_id = ?", [$userId, $tid]);
        if (!$user) { $this->redirect('/settings/users', 'Usuário não encontrado.', 'danger'); return; }

        if (!$newPassword || strlen($newPassword) < 6) {
            $this->redirect('/settings/users', 'A senha deve ter no mínimo 6 caracteres.', 'danger');
            return;
        }
        if ($newPassword !== $confirmPassword) {
            $this->redirect('/settings/users', 'As senhas não conferem.', 'danger');
            return;
        }

        Database::update('users', ['password' => password_hash($newPassword, PASSWORD_DEFAULT)], 'id = ? AND tenant_id = ?', [$userId, $tid]);

        // Log
        try {
            Database::insert('activity_log', [
                'tenant_id' => $tid,
                'user_id' => Auth::id(),
                'action' => 'password_changed',
                'description' => "Senha do usuário {$user->name} (ID:{$userId}) alterada pelo admin.",
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable $e) {}

        $this->redirect('/settings/users', "Senha de {$user->name} alterada com sucesso!");
    }

    public function userDelete(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $user = Database::fetch("SELECT * FROM users WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$user) { $this->redirect('/settings/users', 'Atendente não encontrado.', 'danger'); return; }

        // Não permitir excluir a si mesmo
        if ((int)$user->id === Auth::id()) {
            $this->redirect('/settings/users', 'Você não pode excluir sua própria conta.', 'danger');
            return;
        }

        // Remover departamentos vinculados
        Database::query("DELETE FROM department_users WHERE user_id = ?", [(int)$id]);

        // Desativar em vez de deletar (para preservar histórico de chamados)
        Database::update('users', ['is_active' => 0, 'email' => $user->email . '_deleted_' . time()], 'id = ? AND tenant_id = ?', [(int)$id, $tid]);

        $this->redirect('/settings/users', "Atendente {$user->name} removido com sucesso!");
    }

    public function userLog(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $user = Database::fetch("SELECT * FROM users WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$user) { $this->redirect('/settings/users', 'Usuário não encontrado.', 'danger'); return; }

        $logs = [];
        try {
            $logs = Database::fetchAll(
                "SELECT * FROM user_login_log WHERE user_id = ? AND tenant_id = ? ORDER BY created_at DESC LIMIT 100",
                [(int)$id, $tid]
            );
        } catch (\Throwable $e) {}

        $this->view('settings/user_log', compact('user', 'logs'));
    }

    public function userSessions(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $user = Database::fetch("SELECT * FROM users WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$user) { $this->redirect('/settings/users', 'Usuário não encontrado.', 'danger'); return; }

        $sessions = [];
        try {
            $sessions = Database::fetchAll(
                "SELECT * FROM user_sessions WHERE user_id = ? AND tenant_id = ? ORDER BY last_activity DESC LIMIT 50",
                [(int)$id, $tid]
            );
        } catch (\Throwable $e) {}

        $this->view('settings/user_sessions', compact('user', 'sessions'));
    }

    public function sla(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $departments = Database::fetchAll("SELECT id, name FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $categories = [];
        try { $categories = Database::fetchAll("SELECT id, name FROM categories WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]); } catch (\Throwable $e) {}
        $rules = [];
        try { $rules = Database::fetchAll("SELECT * FROM sla_rules WHERE tenant_id = ? ORDER BY created_at DESC", [$tid]); } catch (\Throwable $e) {}
        $policies = [];
        try { $policies = Database::fetchAll("SELECT * FROM sla_policies WHERE tenant_id = ? ORDER BY priority", [$tid]); } catch (\Throwable $e) {}
        $this->view('settings/sla', compact('departments', 'categories', 'rules', 'policies'));
    }

    public function saveSlaRule(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $tabType = $this->input('tab_type', 'hours');

        $types = [];
        if ($this->input('type_external')) $types[] = 'external';
        if ($this->input('type_internal')) $types[] = 'internal';
        if ($this->input('type_escalated')) $types[] = 'escalated';

        $data = [
            'tenant_id' => $tid,
            'tab_type' => $tabType,
            'department_id' => $this->input('department_id') ?: null,
            'category_id' => $this->input('category_id') ?: null,
            'priority' => $this->input('priority') ?: null,
            'ticket_types' => json_encode($types),
            'hours' => $this->input('hours') ?: null,
            'minutes' => $this->input('minutes') ?: null,
            'hourly_rate' => str_replace(',', '.', $this->input('hourly_rate', '0')),
            'overtime_rate' => str_replace(',', '.', $this->input('overtime_rate', '0')),
            'sla_shift' => $this->input('sla_shift', 'default'),
            'pause_mode' => $this->input('pause_mode') ?: null,
            'email_critical' => $this->input('email_critical') ? 1 : 0,
            'email_urgent' => $this->input('email_urgent') ? 1 : 0,
            'email_expired' => $this->input('email_expired') ? 1 : 0,
            'notification_emails' => $this->input('notification_emails'),
            'apply_priority' => $this->input('apply_priority') ?: null,
        ];

        try { Database::insert('sla_rules', $data); } catch (\Throwable $e) {
            $this->redirect('/settings/sla', 'Erro ao criar regra: ' . $e->getMessage(), 'danger');
            return;
        }
        $this->redirect('/settings/sla', 'Regra SLA criada!');
    }

    public function deleteSlaRule(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        try { Database::query("DELETE FROM sla_rules WHERE id = ? AND tenant_id = ?", [(int)$id, Auth::tenantId()]); } catch (\Throwable $e) {}
        $this->redirect('/settings/sla', 'Regra excluída!');
    }

    public function updateSlaRule(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $id = (int)$this->input('id');
        if (!$id) { $this->redirect('/settings/sla', 'Regra não encontrada.', 'danger'); return; }

        $types = [];
        if ($this->input('type_external')) $types[] = 'external';
        if ($this->input('type_internal')) $types[] = 'internal';
        if ($this->input('type_escalated')) $types[] = 'escalated';

        $data = [
            'department_id' => $this->input('department_id') ?: null,
            'category_id' => $this->input('category_id') ?: null,
            'priority' => $this->input('priority') ?: null,
            'ticket_types' => json_encode($types),
            'hours' => $this->input('hours') ?: null,
            'minutes' => $this->input('minutes') ?: null,
            'hourly_rate' => str_replace(',', '.', $this->input('hourly_rate', '0')),
            'overtime_rate' => str_replace(',', '.', $this->input('overtime_rate', '0')),
            'sla_shift' => $this->input('sla_shift', 'default'),
            'pause_mode' => $this->input('pause_mode') ?: null,
            'email_critical' => $this->input('email_critical') ? 1 : 0,
            'email_urgent' => $this->input('email_urgent') ? 1 : 0,
            'email_expired' => $this->input('email_expired') ? 1 : 0,
            'notification_emails' => $this->input('notification_emails'),
            'apply_priority' => $this->input('apply_priority') ?: null,
        ];

        try {
            Database::update('sla_rules', $data, 'id = ? AND tenant_id = ?', [$id, $tid]);
        } catch (\Throwable $e) {
            $this->redirect('/settings/sla', 'Erro ao atualizar: ' . $e->getMessage(), 'danger');
            return;
        }
        $this->redirect('/settings/sla', 'Regra atualizada!');
    }

    public function saveSla(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $data = $this->validate(['name' => 'required', 'priority' => 'required']);

        $slaData = [
            'name' => $data['name'],
            'priority' => $data['priority'],
            'first_response_hours' => $this->input('first_response_hours') ?: null,
            'resolution_hours' => $this->input('resolution_hours') ?: null,
        ];

        $id = $this->input('id');
        if ($id) {
            Database::update('sla_policies', $slaData, 'id = ? AND tenant_id = ?', [(int)$id, Auth::tenantId()]);
        } else {
            $slaData['tenant_id'] = Auth::tenantId();
            Database::insert('sla_policies', $slaData);
        }
        $this->redirect('/settings/sla', 'Política SLA salva!');
    }

    public function categories(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $categories = Database::fetchAll("SELECT * FROM categories WHERE tenant_id = ? ORDER BY name", [Auth::tenantId()]);
        $this->view('settings/categories', compact('categories'));
    }

    public function saveCategory(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $data = $this->validate(['name' => 'required']);
        $id = $this->input('id');
        if ($id) {
            Database::update('categories', ['name' => $data['name'], 'is_active' => $this->input('is_active') ? 1 : 0], 'id = ? AND tenant_id = ?', [(int)$id, Auth::tenantId()]);
        } else {
            Database::insert('categories', ['tenant_id' => Auth::tenantId(), 'name' => $data['name'], 'is_active' => 1]);
        }
        $this->redirect('/settings/categories', 'Categoria salva!');
    }

    public function customFields(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $fields = [];
        try { $fields = Database::fetchAll("SELECT * FROM custom_fields WHERE tenant_id = ? ORDER BY sort_order, id", [Auth::tenantId()]); } catch (\Throwable $e) {}
        $this->view('settings/custom_fields', compact('fields'));
    }

    public function categoryForm(string $id = null): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $category = null;
        $selectedDepts = [];
        if ($id) {
            $category = Database::fetch("SELECT * FROM categories WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        }
        $departments = Database::fetchAll("SELECT * FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $this->view('settings/categories_form', compact('category', 'departments', 'selectedDepts'));
    }

    public function customFieldForm(string $id = null): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $field = null;
        if ($id) {
            try { $field = Database::fetch("SELECT * FROM custom_fields WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]); } catch (\Throwable $e) {}
        }
        $departments = Database::fetchAll("SELECT * FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $categoriesByDept = [];
        try {
            $cats = Database::fetchAll("SELECT * FROM categories WHERE tenant_id = ? ORDER BY name", [$tid]);
            foreach ($departments as $d) { $categoriesByDept[$d->id] = $cats; }
        } catch (\Throwable $e) {}
        $this->view('settings/custom_fields_form', compact('field', 'departments', 'categoriesByDept'));
    }

    public function saveCustomField(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $data = $this->validate(['name' => 'required']);
        $id = $this->input('id');
        $fields = [
            'name' => $data['name'],
            'field_type' => $this->input('field_type', 'text'),
            'sort_order' => (int)$this->input('sort_order', 0),
            'is_required' => $this->input('is_required') ? 1 : 0,
            'is_active' => 1,
            'show_external_open' => $this->input('show_external_open') ? 1 : 0,
            'show_external_close' => $this->input('show_external_close') ? 1 : 0,
            'show_internal_open' => $this->input('show_internal_open') ? 1 : 0,
            'show_internal_close' => $this->input('show_internal_close') ? 1 : 0,
            'show_chat' => $this->input('show_chat') ? 1 : 0,
            'show_chat_offline' => $this->input('show_chat_offline') ? 1 : 0,
            'show_client_register' => $this->input('show_client_register') ? 1 : 0,
            'show_client_internal' => $this->input('show_client_internal') ? 1 : 0,
            'show_org_register' => $this->input('show_org_register') ? 1 : 0,
            'searchable_clients' => $this->input('searchable_clients') ? 1 : 0,
            'invisible_helpdesk' => $this->input('invisible_helpdesk') ? 1 : 0,
            'show_evaluation' => $this->input('show_evaluation') ? 1 : 0,
            'show_chat_evaluation' => $this->input('show_chat_evaluation') ? 1 : 0,
            'format_type' => $this->input('format_type', 'characters'),
            'format_mask' => $this->input('format_mask'),
            'dept_tickets' => json_encode($_POST['dept_tickets'] ?? []),
            'dept_chat' => json_encode($_POST['dept_chat'] ?? []),
        ];
        try {
            if ($id) {
                Database::update('custom_fields', $fields, 'id = ? AND tenant_id = ?', [(int)$id, Auth::tenantId()]);
            } else {
                $fields['tenant_id'] = Auth::tenantId();
                Database::insert('custom_fields', $fields);
            }
        } catch (\Throwable $e) {}
        $this->redirect('/settings/custom-fields', 'Campo salvo com sucesso!');
    }

    public function deleteCustomField(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        try {
            Database::query("DELETE FROM custom_fields WHERE id = ? AND tenant_id = ?", [(int)$id, Auth::tenantId()]);
        } catch (\Throwable $e) {}
        $this->redirect('/settings/custom-fields', 'Campo excluído com sucesso!');
    }

    // ============ TICKET STATUS ============

    public function ticketStatuses(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $order = ($_GET['order'] ?? 'name') === 'order' ? 'sort_order, name' : 'name';
        $statuses = [];
        try { $statuses = Database::fetchAll("SELECT * FROM ticket_statuses WHERE tenant_id = ? ORDER BY is_active DESC, $order", [Auth::tenantId()]); } catch (\Throwable $e) {}
        $this->view('settings/ticket_status', compact('statuses'));
    }

    public function ticketStatusCreate(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $status = null;
        $departments = Database::fetchAll("SELECT id, name FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [Auth::tenantId()]);
        $this->view('settings/ticket_status_form', compact('status', 'departments'));
    }

    public function ticketStatusEdit(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $status = null;
        try { $status = Database::fetch("SELECT * FROM ticket_statuses WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]); } catch (\Throwable $e) {}
        if (!$status) { $this->redirect('/settings/ticket-status'); return; }
        $departments = Database::fetchAll("SELECT id, name FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $this->view('settings/ticket_status_form', compact('status', 'departments'));
    }

    public function saveTicketStatus(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $name = trim($this->input('name', ''));
        if (!$name) { $this->redirect('/settings/ticket-status', 'Nome é obrigatório.', 'danger'); return; }

        $id = $this->input('id');
        $data = [
            'name' => $name,
            'color' => $this->input('color', '#055ff0'),
            'is_active' => $this->input('is_active') ? 1 : 0,
            'allow_client_close' => $this->input('allow_client_close') ? 1 : 0,
            'ignore_inactivity_close' => $this->input('ignore_inactivity_close') ? 1 : 0,
            'pause_deadline' => $this->input('pause_deadline') ? 1 : 0,
            'email_instructions' => $this->input('email_instructions'),
            'dept_ids' => json_encode($_POST['dept_ids'] ?? []),
        ];

        try {
            if ($id) {
                Database::update('ticket_statuses', $data, 'id = ? AND tenant_id = ?', [(int)$id, $tid]);
            } else {
                $data['tenant_id'] = $tid;
                Database::insert('ticket_statuses', $data);
            }
        } catch (\Throwable $e) {
            $this->redirect('/settings/ticket-status', 'Erro: ' . $e->getMessage(), 'danger');
            return;
        }
        $this->redirect('/settings/ticket-status', 'Status salvo!');
    }

    public function deleteTicketStatus(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        try { Database::query("DELETE FROM ticket_statuses WHERE id = ? AND tenant_id = ?", [(int)$id, Auth::tenantId()]); } catch (\Throwable $e) {}
        $this->redirect('/settings/ticket-status', 'Status excluído!');
    }

    public function ticketStatusTickets(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $status = null;
        try { $status = Database::fetch("SELECT * FROM ticket_statuses WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]); } catch (\Throwable $e) {}
        if (!$status) { $this->redirect('/settings/ticket-status'); return; }

        $statusName = $status->name;
        $statusColor = $status->color ?? '#055ff0';

        $tickets = [];
        try {
            // Try custom_status_id first, fall back to name match
            $tickets = Database::fetchAll(
                "SELECT t.*, d.name as dept_name, u.name as agent_name,
                 COALESCE((SELECT name FROM users WHERE id = t.client_id), (SELECT name FROM users WHERE id = t.created_by)) as client_name
                 FROM tickets t
                 LEFT JOIN departments d ON d.id = t.department_id
                 LEFT JOIN users u ON u.id = t.assigned_to
                 WHERE t.tenant_id = ? AND (t.custom_status_id = ? OR t.status = ?)
                 ORDER BY t.created_at DESC
                 LIMIT 100",
                [$tid, (int)$id, strtolower($statusName)]
            );
        } catch (\Throwable $e) {
            // Fallback without custom_status_id column
            try {
                $tickets = Database::fetchAll(
                    "SELECT t.*, d.name as dept_name, u.name as agent_name,
                     COALESCE((SELECT name FROM users WHERE id = t.client_id), (SELECT name FROM users WHERE id = t.created_by)) as client_name
                     FROM tickets t
                     LEFT JOIN departments d ON d.id = t.department_id
                     LEFT JOIN users u ON u.id = t.assigned_to
                     WHERE t.tenant_id = ? AND t.status = ?
                     ORDER BY t.created_at DESC
                     LIMIT 100",
                    [$tid, strtolower($statusName)]
                );
            } catch (\Throwable $e2) {}
        }

        $this->view('settings/ticket_status_tickets', compact('tickets', 'statusName', 'statusColor'));
    }

    // ============ RESPONSES ============

    public function responses(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $responses = [];
        try { $responses = Database::fetchAll("SELECT * FROM canned_responses WHERE tenant_id = ? ORDER BY title", [Auth::tenantId()]); } catch (\Throwable $e) {}
        $this->view('settings/responses', compact('responses'));
    }

    public function responseCreate(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $response = null;
        $departments = Database::fetchAll("SELECT id, name FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [Auth::tenantId()]);
        $this->view('settings/responses_form', compact('response', 'departments'));
    }

    public function responseEdit(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $tid = Auth::tenantId();
        $response = null;
        try { $response = Database::fetch("SELECT * FROM canned_responses WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]); } catch (\Throwable $e) {}
        if (!$response) { $this->redirect('/settings/responses'); return; }
        $departments = Database::fetchAll("SELECT id, name FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $this->view('settings/responses_form', compact('response', 'departments'));
    }

    public function saveResponse(): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        $title = trim($this->input('title', ''));
        $content = $this->input('content', '');
        if (!$title) { $this->redirect('/settings/responses', 'Título é obrigatório.', 'danger'); return; }

        $id = $this->input('id');
        $data = [
            'title' => $title,
            'content' => $content,
            'use_chat' => $this->input('use_chat') ? 1 : 0,
            'use_tickets' => $this->input('use_tickets') ? 1 : 0,
            'dept_ids' => json_encode($_POST['dept_ids'] ?? []),
        ];

        try {
            if ($id) {
                Database::update('canned_responses', $data, 'id = ? AND tenant_id = ?', [(int)$id, Auth::tenantId()]);
            } else {
                $data['tenant_id'] = Auth::tenantId();
                Database::insert('canned_responses', $data);
            }
        } catch (\Throwable $e) {}
        $this->redirect('/settings/responses', 'Resposta padrão salva!');
    }

    public function deleteResponse(string $id): void
    {
        Auth::requireRole('superadmin', 'admin', 'partner_admin');
        try { Database::query("DELETE FROM canned_responses WHERE id = ? AND tenant_id = ?", [(int)$id, Auth::tenantId()]); } catch (\Throwable $e) {}
        $this->redirect('/settings/responses', 'Resposta excluída!');
    }
}
