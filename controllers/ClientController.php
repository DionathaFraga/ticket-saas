<?php
namespace Controllers;

use Core\{Controller, Auth, Database};

class ClientController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();
        $search = $this->input('search', '');
        $orgFilter = $this->input('organization_id', '');
        $validation = $this->input('validation', '');
        $order = $this->input('order', 'name');
        $page = max(1, (int)$this->input('page', 1));

        $where = "c.tenant_id = ?";
        $params = [$tid];

        if ($search) {
            $where .= " AND (c.name LIKE ? OR c.email LIKE ? OR c.cnpj LIKE ? OR c.fantasy_name LIKE ?)";
            $s = "%{$search}%";
            $params = array_merge($params, [$s, $s, $s, $s]);
        }
        if ($orgFilter) {
            $where .= " AND c.organization_id = ?";
            $params[] = (int)$orgFilter;
        }
        if ($validation === 'validated') {
            $where .= " AND c.is_validated = 1";
        } elseif ($validation === 'not_validated') {
            $where .= " AND c.is_validated = 0";
        }

        // Order
        $orderMap = [
            'name' => 'c.name',
            'phone' => 'c.phone',
            'email' => 'c.email',
            'organization' => 'o.name',
        ];
        $orderBy = $orderMap[$order] ?? 'c.name';

        $total = Database::fetch("SELECT COUNT(*) as total FROM clients c LEFT JOIN organizations o ON c.organization_id = o.id WHERE {$where}", $params)->total;
        $pagination = paginate($total, 20, $page);

        $clients = Database::fetchAll(
            "SELECT c.*, o.name as org_name
             FROM clients c LEFT JOIN organizations o ON c.organization_id = o.id
             WHERE {$where} ORDER BY {$orderBy} ASC
             LIMIT {$pagination->per_page} OFFSET {$pagination->offset}",
            $params
        );

        $organizations = Database::fetchAll("SELECT * FROM organizations WHERE tenant_id = ? ORDER BY name", [$tid]);

        $this->view('clients/index', compact('clients', 'pagination', 'search', 'organizations', 'orgFilter'));
    }

    public function create(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();
        $organizations = Database::fetchAll("SELECT * FROM organizations WHERE tenant_id = ? ORDER BY name", [$tid]);
        $modules = $this->getModules($tid);
        $clientModules = [];
        $this->view('clients/form', ['client' => null, 'organizations' => $organizations, 'modules' => $modules, 'clientModules' => $clientModules]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        $data = $this->validate([
            'name' => 'required|min:2',
            'email' => 'required|email',
        ]);

        $tid = Auth::tenantId();

        $clientId = Database::insert('clients', [
            'tenant_id' => $tid,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $this->input('phone'),
            'cnpj' => $this->input('cnpj'),
            'fantasy_name' => $this->input('fantasy_name'),
            'organization_id' => $this->input('organization_id') ?: null,
            'address' => $this->input('address'),
            'identificador_interno' => $this->input('identificador_interno'),
            'inscricao_estadual' => $this->input('inscricao_estadual'),
            'nome_contato' => $this->input('nome_contato'),
            'vendedor' => $this->input('vendedor'),
            'filial' => $this->input('filial'),
            'fone2' => $this->input('fone2'),
            'fone3' => $this->input('fone3'),
            'fone4' => $this->input('fone4'),
            'observacoes' => $this->input('observacoes'),
            'nome_gerente' => $this->input('nome_gerente'),
            'password' => $this->input('password') ? password_hash($this->input('password'), PASSWORD_DEFAULT) : null,
        ]);

        // Save modules
        $this->saveModules($clientId);

        $this->redirect('/clients', 'Cliente criado com sucesso!');
    }

    /**
     * API: Create client from modal (AJAX)
     */
    public function apiCreate(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json');
        $tid = Auth::tenantId();

        $name = trim($_POST['name'] ?? '');
        if (!$name) {
            echo json_encode(['success' => false, 'error' => 'Nome e obrigatorio']);
            exit;
        }

        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $orgId = !empty($_POST['organization_id']) ? (int)$_POST['organization_id'] : null;

        try {
            $clientData = [
                'tenant_id' => $tid,
                'name' => $name,
                'email' => $email ?: null,
                'phone' => $phone ?: null,
                'organization_id' => $orgId,
                'fantasy_name' => trim($_POST['fantasy_name'] ?? '') ?: null,
                'cnpj' => trim($_POST['cnpj'] ?? '') ?: null,
                'address' => trim($_POST['address'] ?? '') ?: null,
                'identificador_interno' => trim($_POST['identificador_interno'] ?? '') ?: null,
                'inscricao_estadual' => trim($_POST['inscricao_estadual'] ?? '') ?: null,
                'nome_contato' => trim($_POST['nome_contato'] ?? '') ?: null,
                'vendedor' => trim($_POST['vendedor'] ?? '') ?: null,
                'filial' => trim($_POST['filial'] ?? '') ?: null,
                'fone2' => trim($_POST['fone2'] ?? '') ?: null,
                'fone3' => trim($_POST['fone3'] ?? '') ?: null,
                'fone4' => trim($_POST['fone4'] ?? '') ?: null,
                'observacoes' => trim($_POST['observacoes'] ?? '') ?: null,
                'nome_gerente' => trim($_POST['nome_gerente'] ?? '') ?: null,
            ];

            if (!empty($_POST['password'])) {
                $clientData['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }

            $clientId = Database::insert('clients', $clientData);

            // Save modules
            if (!empty($_POST['modules']) && is_array($_POST['modules'])) {
                foreach ($_POST['modules'] as $modId) {
                    try {
                        Database::insert('client_modules', ['client_id' => $clientId, 'module_id' => (int)$modId]);
                    } catch (\Throwable $e) {}
                }
            }

            echo json_encode([
                'success' => true,
                'id' => $clientId,
                'name' => $name,
                'email' => $email,
            ]);
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    public function edit(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();
        $client = Database::fetch("SELECT * FROM clients WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$client) $this->redirect('/clients', 'Cliente nao encontrado.', 'danger');

        $organizations = Database::fetchAll("SELECT * FROM organizations WHERE tenant_id = ? ORDER BY name", [$tid]);
        $modules = $this->getModules($tid);
        $clientModules = $this->getClientModules((int)$id);

        $this->view('clients/form', compact('client', 'organizations', 'modules', 'clientModules'));
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        $data = $this->validate(['name' => 'required|min:2', 'email' => 'required|email']);

        $updateData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $this->input('phone'),
            'cnpj' => $this->input('cnpj'),
            'fantasy_name' => $this->input('fantasy_name'),
            'organization_id' => $this->input('organization_id') ?: null,
            'address' => $this->input('address'),
            'identificador_interno' => $this->input('identificador_interno'),
            'inscricao_estadual' => $this->input('inscricao_estadual'),
            'nome_contato' => $this->input('nome_contato'),
            'vendedor' => $this->input('vendedor'),
            'filial' => $this->input('filial'),
            'fone2' => $this->input('fone2'),
            'fone3' => $this->input('fone3'),
            'fone4' => $this->input('fone4'),
            'observacoes' => $this->input('observacoes'),
            'nome_gerente' => $this->input('nome_gerente'),
        ];

        if ($this->input('password')) {
            $updateData['password'] = password_hash($this->input('password'), PASSWORD_DEFAULT);
        }

        Database::update('clients', $updateData, 'id = ? AND tenant_id = ?', [(int)$id, Auth::tenantId()]);

        // Save modules
        $this->saveModules((int)$id);

        $this->redirect('/clients', 'Cliente atualizado!');
    }

    public function validate_client(string $id): void
    {
        Auth::requireLogin();
        Database::update('clients', ['is_validated' => 1], 'id = ? AND tenant_id = ?', [(int)$id, Auth::tenantId()]);
        $this->redirect('/clients', 'Cliente validado com sucesso!');
    }

    private function getModules(int $tenantId): array
    {
        try {
            return Database::fetchAll("SELECT * FROM software_modules WHERE tenant_id = ? AND is_active = 1 ORDER BY sort_order, name", [$tenantId]);
        } catch (\Throwable $e) {
            return []; // Table may not exist yet
        }
    }

    private function getClientModules(int $clientId): array
    {
        try {
            $rows = Database::fetchAll("SELECT module_id FROM client_modules WHERE client_id = ?", [$clientId]);
            return array_map(fn($r) => $r->module_id, $rows);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function saveModules(int $clientId): void
    {
        $modules = $_POST['modules'] ?? [];
        try {
            Database::delete('client_modules', 'client_id = ?', [$clientId]);
            foreach ($modules as $modId) {
                Database::insert('client_modules', [
                    'client_id' => $clientId,
                    'module_id' => (int)$modId,
                ]);
            }
        } catch (\Throwable $e) {
            // Table may not exist yet, ignore
        }
    }

    public function sla(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $client = Database::fetch("SELECT * FROM clients WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$client) { $this->redirect('/clients', 'Cliente nao encontrado.', 'danger'); return; }

        $sla = null;
        try {
            $sla = Database::fetch("SELECT * FROM client_sla WHERE client_id = ?", [(int)$id]);
        } catch (\Throwable $e) {}

        if (!$sla) $sla = (object)['monthly_quota'=>0,'block_tickets'=>0,'is_active'=>1];

        // Fetch SLA rules with department/category names
        $rules = [];
        try {
            $rules = Database::fetchAll(
                "SELECT r.*, d.name as department_name, cat.name as category_name
                 FROM client_sla_rules r
                 LEFT JOIN departments d ON r.department_id = d.id
                 LEFT JOIN categories cat ON r.category_id = cat.id
                 WHERE r.client_id = ? ORDER BY r.id DESC",
                [(int)$id]
            );
        } catch (\Throwable $e) {}

        $departments = Database::fetchAll("SELECT * FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $categories = Database::fetchAll("SELECT * FROM categories WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);

        $this->view('clients/sla', compact('client', 'sla', 'rules', 'departments', 'categories'));
    }

    public function saveSla(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $data = [
            'client_id' => (int)$id,
            'tenant_id' => $tid,
            'monthly_quota' => (int)$this->input('monthly_quota', 0),
            'block_tickets' => $this->input('block_tickets') ? 1 : 0,
            'is_active' => $this->input('is_active') ? 1 : 0,
        ];

        try {
            $existing = Database::fetch("SELECT id FROM client_sla WHERE client_id = ?", [(int)$id]);
            if ($existing) {
                Database::update('client_sla', $data, 'client_id = ?', [(int)$id]);
            } else {
                Database::insert('client_sla', $data);
            }
        } catch (\Throwable $e) {}

        $this->redirect("/clients/{$id}/sla", 'SLA salvo com sucesso!');
    }

    public function saveRule(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $client = Database::fetch("SELECT * FROM clients WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$client) { $this->redirect('/clients', 'Cliente nao encontrado.', 'danger'); return; }

        $data = [
            'client_id' => (int)$id,
            'tenant_id' => $tid,
            'rule_type' => $this->input('rule_type', 'contrato'),
            'department_id' => $this->input('department_id') ?: null,
            'category_id' => $this->input('category_id') ?: null,
            'priority' => $this->input('priority') ?: null,
            'hours' => (int)$this->input('hours', 0),
            'minutes' => (int)$this->input('minutes', 0),
            'hourly_rate' => str_replace(',', '.', $this->input('hourly_rate', '0')),
            'overtime_rate' => str_replace(',', '.', $this->input('overtime_rate', '0')),
            'sla_shift' => $this->input('sla_shift', 'default'),
            'pause_type' => $this->input('pause_type', 'none'),
            'email_critical' => $this->input('email_critical') ? 1 : 0,
            'email_urgent' => $this->input('email_urgent') ? 1 : 0,
            'email_expired' => $this->input('email_expired') ? 1 : 0,
            'notification_emails' => $this->input('notification_emails', ''),
        ];

        try {
            Database::insert('client_sla_rules', $data);
            $this->redirect("/clients/{$id}/sla", 'Regra criada com sucesso!');
        } catch (\Throwable $e) {
            $this->redirect("/clients/{$id}/sla", 'Erro: ' . $e->getMessage(), 'danger');
        }
    }

    public function deleteRule(string $clientId, string $ruleId): void
    {
        Auth::requireLogin();
        try {
            Database::query("DELETE FROM client_sla_rules WHERE id = ? AND client_id = ?", [(int)$ruleId, (int)$clientId]);
        } catch (\Throwable $e) {}
        $this->redirect("/clients/{$clientId}/sla", 'Regra excluida.');
    }

    public function departments(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $client = Database::fetch("SELECT * FROM clients WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$client) { $this->redirect('/clients', 'Cliente nao encontrado.', 'danger'); return; }

        $departments = Database::fetchAll("SELECT * FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);

        // Get assigned departments
        $assigned = [];
        try {
            $rows = Database::fetchAll("SELECT department_id FROM client_departments WHERE client_id = ?", [(int)$id]);
            foreach ($rows as $r) $assigned[] = (int)$r->department_id;
        } catch (\Throwable $e) {}

        $this->view('clients/departments', compact('client', 'departments', 'assigned'));
    }

    public function saveDepartments(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        try {
            Database::query("DELETE FROM client_departments WHERE client_id = ?", [(int)$id]);
            $deptIds = $this->input('departments') ?: [];
            foreach ($deptIds as $deptId) {
                Database::insert('client_departments', [
                    'client_id' => (int)$id,
                    'department_id' => (int)$deptId,
                ]);
            }
        } catch (\Throwable $e) {}

        $this->redirect("/clients/{$id}/departments", 'Departamentos atualizados!');
    }

    public function hours(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $client = Database::fetch("SELECT * FROM clients WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$client) { $this->redirect('/clients', 'Cliente nao encontrado.', 'danger'); return; }

        $period = $this->input('period', 'all');
        $fromMonth = $this->input('from_month', date('m'));
        $fromYear = $this->input('from_year', date('Y'));
        $toMonth = $this->input('to_month', date('m'));
        $toYear = $this->input('to_year', date('Y'));
        $detailed = $this->input('detailed', 0);

        $where = "t.client_id = ? AND t.tenant_id = ?";
        $params = [(int)$id, $tid];

        if ($period === 'interval') {
            $from = "{$fromYear}-{$fromMonth}-01";
            $to = date('Y-m-t', strtotime("{$toYear}-{$toMonth}-01"));
            $where .= " AND t.created_at BETWEEN ? AND ?";
            $params[] = $from;
            $params[] = $to . ' 23:59:59';
        }

        $tickets = Database::fetchAll(
            "SELECT t.*, d.name as department_name, u.name as agent_name
             FROM tickets t
             LEFT JOIN departments d ON t.department_id = d.id
             LEFT JOIN users u ON t.assigned_to = u.id
             WHERE {$where} ORDER BY t.created_at DESC",
            $params
        );

        // Calculate total time
        $totalMinutes = 0;
        foreach ($tickets as $t) {
            if (!empty($t->resolved_at) && !empty($t->created_at)) {
                $totalMinutes += (strtotime($t->resolved_at) - strtotime($t->created_at)) / 60;
            }
        }

        $this->view('clients/hours', compact('client', 'tickets', 'totalMinutes', 'period', 'fromMonth', 'fromYear', 'toMonth', 'toYear', 'detailed'));
    }
}
