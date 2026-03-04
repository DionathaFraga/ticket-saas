<?php
namespace Controllers;

use Core\{Controller, Auth, Database, Tenant, StorageManager};

class TicketController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $filter = $this->input('filter', '');
        $search = $this->input('q', $this->input('search', ''));
        $priority = $this->input('priority', '');
        $status = $this->input('status', '');
        $department = $this->input('dept', $this->input('department_id', ''));
        $category = $this->input('category', '');
        $clientFilter = $this->input('client', '');
        $page = max(1, (int)$this->input('page', 1));

        $where = "t.tenant_id = ?";
        $params = [$tid];

        // Filters
        switch ($filter) {
            case 'awaiting_agent':
                $where .= " AND t.status IN ('new','awaiting_agent') AND (t.assigned_to IS NULL OR t.assigned_to = 0)";
                break;
            case 'awaiting_approval':
                $where .= " AND t.status = 'pending'";
                break;
            case 'all_deadline_overdue':
                $where .= " AND t.deadline IS NOT NULL AND t.deadline < NOW()";
                break;
            case 'deadline_overdue':
                $where .= " AND t.deadline IS NOT NULL AND t.deadline < NOW() AND t.status NOT IN ('closed','cancelled','resolved')";
                break;
            case 'init_overdue':
                $where .= " AND t.scheduled_at IS NOT NULL AND t.scheduled_at < NOW() AND t.status NOT IN ('closed','cancelled','resolved')";
                break;
            case 'startup':
                $where .= " AND t.status = 'new'";
                break;
        }

        if ($search) {
            $where .= " AND (t.subject LIKE ? OR t.ticket_number LIKE ? OR c.name LIKE ?)";
            $searchParam = "%{$search}%";
            $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
        }

        if ($priority) {
            $where .= " AND t.priority = ?";
            $params[] = $priority;
        }

        if ($status) {
            if ($status === 'open') $where .= " AND t.status NOT IN ('closed','cancelled','resolved')";
            elseif ($status === 'closed') $where .= " AND t.status IN ('closed','resolved')";
            elseif ($status === 'cancelled') $where .= " AND t.status = 'cancelled'";
            else { $where .= " AND t.status = ?"; $params[] = $status; }
        }

        if ($category) {
            $where .= " AND t.category_id = ?";
            $params[] = (int)$category;
        }

        if ($department) {
            $where .= " AND t.department_id = ?";
            $params[] = (int)$department;
        }

        // Client filter
        $clientName = '';
        if ($clientFilter) {
            $where .= " AND t.client_id = ?";
            $params[] = (int)$clientFilter;
            $clientObj = Database::fetch("SELECT name, cnpj FROM clients WHERE id = ? AND tenant_id = ?", [(int)$clientFilter, $tid]);
            if ($clientObj) {
                $clientName = $clientObj->name;
                if (!empty($clientObj->cnpj)) $clientName .= ' - ' . $clientObj->cnpj;
            }
        }

        // Agent filter (chamados vinculados ao atendente)
        $agentFilter = $this->input('agent', '');
        $agentName = '';
        if ($agentFilter) {
            $where .= " AND t.assigned_to = ?";
            $params[] = (int)$agentFilter;
            $agentObj = Database::fetch("SELECT name FROM users WHERE id = ? AND tenant_id = ?", [(int)$agentFilter, $tid]);
            if ($agentObj) $agentName = $agentObj->name;
        }

        // Order
        $order = match($this->input('order', 'date_desc')) {
            'date_asc' => 't.created_at ASC',
            'priority' => "FIELD(t.priority,'urgente','alta','normal','baixa'), t.created_at DESC",
            'subject' => 't.subject ASC',
            default => 't.created_at DESC',
        };

        $total = Database::fetch(
            "SELECT COUNT(*) as total FROM tickets t LEFT JOIN clients c ON t.client_id = c.id WHERE {$where}", $params
        )->total;

        $pagination = paginate($total, 20, $page);

        $tickets = Database::fetchAll(
            "SELECT t.*, c.name as client_name, d.name as department_name, u.name as agent_name,
                    o.name as org_name, cat.name as category_name,
                    ts.name as custom_status_name, ts.color as custom_status_color
             FROM tickets t 
             LEFT JOIN clients c ON t.client_id = c.id
             LEFT JOIN departments d ON t.department_id = d.id
             LEFT JOIN users u ON t.assigned_to = u.id
             LEFT JOIN organizations o ON t.organization_id = o.id
             LEFT JOIN categories cat ON t.category_id = cat.id
             LEFT JOIN ticket_statuses ts ON t.custom_status_id = ts.id
             WHERE {$where}
             ORDER BY {$order}
             LIMIT {$pagination->per_page} OFFSET {$pagination->offset}",
            $params
        );

        $departments = Database::fetchAll("SELECT * FROM departments WHERE tenant_id = ? AND is_active = 1", [$tid]);

        // Category name for title
        $categoryName = '';
        if ($category) {
            $catObj = Database::fetch("SELECT name FROM categories WHERE id = ? AND tenant_id = ?", [(int)$category, $tid]);
            if ($catObj) $categoryName = $catObj->name;
        }

        // Tab counts
        $ticketCounts = [
            'all' => Database::count('tickets', 'tenant_id = ?', [$tid]),
            'open' => Database::count('tickets', 'tenant_id = ? AND status NOT IN ("closed","cancelled","resolved")', [$tid]),
            'awaiting_agent' => Database::count('tickets', 'tenant_id = ? AND status IN ("new","awaiting_agent") AND (assigned_to IS NULL OR assigned_to = 0)', [$tid]),
            'closed' => Database::count('tickets', 'tenant_id = ? AND status IN ("closed","resolved")', [$tid]),
            'deadline_overdue' => Database::count('tickets', 'tenant_id = ? AND deadline IS NOT NULL AND deadline < NOW() AND status NOT IN ("closed","cancelled","resolved")', [$tid]),
        ];

        $this->view('tickets/index', compact('tickets', 'pagination', 'filter', 'search', 'departments', 'ticketCounts', 'priority', 'status', 'department', 'categoryName', 'category', 'clientName', 'clientFilter', 'agentName', 'agentFilter'));
    }

    public function myTickets(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();
        $userId = Auth::id();
        $page = max(1, (int)$this->input('page', 1));
        $filter = $this->input('filter', '');
        $status = $this->input('status', '');
        $priority = $this->input('priority', '');
        $search = $this->input('q', '');

        $where = "t.tenant_id = ? AND t.assigned_to = ?";
        $params = [$tid, $userId];

        // Status filters
        if ($status === 'open') $where .= " AND t.status IN ('open','pending','awaiting_client','awaiting_agent','on_hold','new')";
        elseif ($status === 'not_started') $where .= " AND t.status = 'new'";
        elseif ($status === 'closed') $where .= " AND t.status IN ('closed','resolved')";
        elseif ($status === 'replied') $where .= " AND t.status = 'awaiting_client'";

        // Special filters
        if ($filter === 'deadline_overdue') $where .= " AND t.deadline IS NOT NULL AND t.deadline < NOW() AND t.status NOT IN ('closed','resolved','cancelled')";
        elseif ($filter === 'init_overdue') $where .= " AND t.first_response_at IS NULL AND t.created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR) AND t.status NOT IN ('closed','resolved','cancelled')";

        // Priority filter
        if ($priority) {
            $where .= " AND t.priority = ?";
            $params[] = $priority;
        }

        // Search
        if ($search) {
            $where .= " AND (t.subject LIKE ? OR c.name LIKE ?)";
            $searchParam = "%{$search}%";
            $params[] = $searchParam;
            $params[] = $searchParam;
        }

        // Order
        $order = match($this->input('order', 'date_desc')) {
            'date_asc' => 't.created_at ASC',
            'priority' => "FIELD(t.priority,'urgente','alta','normal','baixa'), t.created_at DESC",
            default => 't.updated_at DESC',
        };

        $total = Database::fetch(
            "SELECT COUNT(*) as total FROM tickets t LEFT JOIN clients c ON t.client_id = c.id WHERE {$where}", $params
        )->total;
        $pagination = paginate($total, 20, $page);

        $tickets = Database::fetchAll(
            "SELECT t.*, c.name as client_name, d.name as department_name, u.name as agent_name,
                    ts.name as custom_status_name, ts.color as custom_status_color
             FROM tickets t 
             LEFT JOIN clients c ON t.client_id = c.id
             LEFT JOIN departments d ON t.department_id = d.id
             LEFT JOIN users u ON t.assigned_to = u.id
             LEFT JOIN ticket_statuses ts ON t.custom_status_id = ts.id
             WHERE {$where}
             ORDER BY {$order}
             LIMIT {$pagination->per_page} OFFSET {$pagination->offset}",
            $params
        );

        $this->view('tickets/my_tickets', compact('tickets', 'pagination', 'filter', 'status', 'priority'));
    }

    public function create(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $departments = Database::fetchAll("SELECT * FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $clients = Database::fetchAll("SELECT * FROM clients WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $agents = Database::fetchAll("SELECT * FROM users WHERE tenant_id = ? AND is_active = 1 AND role IN ('superadmin','admin','agent','partner_admin') ORDER BY name", [$tid]);
        $categories = Database::fetchAll("SELECT * FROM categories WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $organizations = [];
        try { $organizations = Database::fetchAll("SELECT * FROM organizations WHERE tenant_id = ? ORDER BY name", [$tid]); } catch (\Throwable $e) {}
        $modules = [];
        try { $modules = Database::fetchAll("SELECT * FROM software_modules WHERE tenant_id = ? AND is_active = 1 ORDER BY sort_order, name", [$tid]); } catch (\Throwable $e) {}

        $this->view('tickets/create', compact('departments', 'clients', 'agents', 'categories', 'organizations', 'modules'));
    }

    public function store(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $data = $this->validate([
            'subject' => 'required|min:3|max:500',
            'department_id' => 'required',
        ]);

        $ticketNumber = generateTicketNumber();
        $clientId = $this->input('client_id') ?: null;
        $assignedTo = $this->input('assigned_to') ?: null;
        $priorityVal = $this->input('priority') ?: 'normal';
        $descriptionVal = $this->input('description') ?: '';

        try {
            $ticketId = Database::insert('tickets', [
                'tenant_id' => $tid,
                'ticket_number' => $ticketNumber,
                'subject' => $data['subject'],
                'description' => $descriptionVal,
                'department_id' => (int)$data['department_id'],
                'category_id' => $this->input('category_id') ?: null,
                'client_id' => $clientId ? (int)$clientId : null,
                'assigned_to' => $assignedTo ? (int)$assignedTo : null,
                'created_by' => Auth::id(),
                'status' => $assignedTo ? 'open' : 'new',
                'priority' => $priorityVal,
                'deadline' => $this->input('deadline') ?: null,
                'scheduled_at' => $this->input('scheduled_at') ?: null,
            ]);

            // If insert returned 0, try to find the ticket by ticket_number
            if (!$ticketId) {
                $found = Database::fetch("SELECT id FROM tickets WHERE ticket_number = ? AND tenant_id = ?", [$ticketNumber, $tid]);
                $ticketId = $found ? (int)$found->id : 0;
            }

            if (!$ticketId) {
                $this->redirect('/tickets', 'Erro ao criar chamado. Tente novamente.', 'danger');
                return;
            }

            // Log
            try {
                Database::insert('activity_log', [
                    'tenant_id' => $tid,
                    'ticket_id' => $ticketId,
                    'user_id' => Auth::id(),
                    'action' => 'ticket_created',
                    'description' => "Chamado {$ticketNumber} criado",
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                ]);
            } catch (\Throwable $e) {
                // Log table might not exist - don't block ticket creation
            }

            // Handle file upload
            if (!empty($_FILES['attachment']['name'])) {
                $this->handleUpload($ticketId);
            }

            $this->redirect('/tickets/' . $ticketId, 'Chamado criado com sucesso!');
        } catch (\Throwable $e) {
            $this->redirect('/tickets', 'Erro ao criar chamado: ' . $e->getMessage(), 'danger');
        }
    }

    public function show(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $ticket = null;

        // Try full query with all JOINs
        try {
            $ticket = Database::fetch(
                "SELECT t.*, c.name as client_name, c.email as client_email, c.phone as client_phone,
                        d.name as department_name, u.name as agent_name, o.name as org_name,
                        cat.name as category_name, cb.name as created_by_name, cb.avatar_url as created_by_avatar,
                        ts.name as custom_status_name, ts.color as custom_status_color
                 FROM tickets t
                 LEFT JOIN clients c ON t.client_id = c.id
                 LEFT JOIN departments d ON t.department_id = d.id
                 LEFT JOIN users u ON t.assigned_to = u.id
                 LEFT JOIN organizations o ON t.organization_id = o.id
                 LEFT JOIN categories cat ON t.category_id = cat.id
                 LEFT JOIN users cb ON t.created_by = cb.id
                 LEFT JOIN ticket_statuses ts ON t.custom_status_id = ts.id
                 WHERE t.id = ? AND t.tenant_id = ?",
                [(int)$id, $tid]
            );
        } catch (\Throwable $e) {}

        // Fallback: simpler query
        if (!$ticket) {
            try {
                $ticket = Database::fetch(
                    "SELECT t.*, d.name as department_name, u.name as agent_name
                     FROM tickets t
                     LEFT JOIN departments d ON t.department_id = d.id
                     LEFT JOIN users u ON t.assigned_to = u.id
                     WHERE t.id = ? AND t.tenant_id = ?",
                    [(int)$id, $tid]
                );
            } catch (\Throwable $e) {}
        }

        // Ultimate fallback: bare select
        if (!$ticket) {
            try {
                $ticket = Database::fetch(
                    "SELECT * FROM tickets WHERE id = ? AND tenant_id = ?",
                    [(int)$id, $tid]
                );
            } catch (\Throwable $e) {}
        }

        if (!$ticket) {
            $this->redirect('/tickets', 'Chamado não encontrado.', 'danger');
            return;
        }

        // Fill missing fields
        $ticket->client_name = $ticket->client_name ?? '';
        $ticket->client_email = $ticket->client_email ?? '';
        $ticket->client_phone = $ticket->client_phone ?? '';
        $ticket->org_name = $ticket->org_name ?? '';
        $ticket->category_name = $ticket->category_name ?? '';
        $ticket->created_by_name = $ticket->created_by_name ?? '';
        $ticket->department_name = $ticket->department_name ?? '';
        $ticket->agent_name = $ticket->agent_name ?? '';

        $replies = [];
        try {
            $replies = Database::fetchAll(
                "SELECT r.*, u.name as user_name, u.avatar_url as user_avatar, cl.name as client_name
                 FROM ticket_replies r
                 LEFT JOIN users u ON r.user_id = u.id
                 LEFT JOIN clients cl ON r.client_id = cl.id
                 WHERE r.ticket_id = ?
                 ORDER BY r.created_at ASC",
                [(int)$id]
            );
        } catch (\Throwable $e) {}

        $attachments = [];
        try {
            $attachments = Database::fetchAll(
                "SELECT * FROM attachments WHERE ticket_id = ? ORDER BY created_at", [(int)$id]
            );
        } catch (\Throwable $e) {}

        $logs = [];
        try {
            $logs = Database::fetchAll(
                "SELECT al.*, u.name as user_name FROM activity_log al
                 LEFT JOIN users u ON al.user_id = u.id
                 WHERE al.ticket_id = ? ORDER BY al.created_at DESC LIMIT 20",
                [(int)$id]
            );
        } catch (\Throwable $e) {}

        $agents = [];
        try {
            $agents = Database::fetchAll(
                "SELECT * FROM users WHERE tenant_id = ? AND is_active = 1 AND role IN ('superadmin','admin','agent','partner_admin') ORDER BY name",
                [$tid]
            );
        } catch (\Throwable $e) {}

        $departments = [];
        try {
            $departments = Database::fetchAll("SELECT * FROM departments WHERE tenant_id = ? AND is_active = 1", [$tid]);
        } catch (\Throwable $e) {}

        // Load full client data for sidebar details
        $clientFull = null;
        $clientModules = [];
        if (!empty($ticket->client_id)) {
            try {
                $clientFull = Database::fetch(
                    "SELECT c.*, o.name as org_name FROM clients c 
                     LEFT JOIN organizations o ON c.organization_id = o.id 
                     WHERE c.id = ? AND c.tenant_id = ?",
                    [(int)$ticket->client_id, $tid]
                );
            } catch (\Throwable $e) {}
            try {
                $clientModules = Database::fetchAll(
                    "SELECT sm.name FROM client_modules cm 
                     JOIN software_modules sm ON cm.module_id = sm.id 
                     WHERE cm.client_id = ?",
                    [(int)$ticket->client_id]
                );
            } catch (\Throwable $e) {}
        }

        $customStatuses = [];
        try {
            $customStatuses = Database::fetchAll("SELECT * FROM ticket_statuses WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        } catch (\Throwable $e) {}

        $this->view('tickets/show', compact('ticket', 'replies', 'attachments', 'logs', 'agents', 'departments', 'clientFull', 'clientModules', 'customStatuses'));
    }

    public function reply(string $id): void
    {
        Auth::requireLogin();
        $message = $this->input('message');
        if (!$message) {
            $this->redirect("/tickets/{$id}", 'Mensagem é obrigatória.', 'danger');
        }

        $isInternal = $this->input('is_internal') ? 1 : 0;

        Database::insert('ticket_replies', [
            'ticket_id' => (int)$id,
            'user_id' => Auth::id(),
            'message' => $message,
            'is_internal' => $isInternal,
        ]);

        // Update ticket status
        $newStatus = $this->input('new_status');
        if ($newStatus) {
            $this->changeStatus((int)$id, $newStatus);
        } else {
            Database::update('tickets', ['status' => 'awaiting_client'], 'id = ?', [(int)$id]);
        }

        // First response tracking
        $ticket = Database::fetch("SELECT first_response_at FROM tickets WHERE id = ?", [(int)$id]);
        if (!$ticket->first_response_at) {
            Database::update('tickets', ['first_response_at' => date('Y-m-d H:i:s')], 'id = ?', [(int)$id]);
        }

        if (!empty($_FILES['attachment']['name'])) {
            $replyId = Database::getInstance()->lastInsertId();
            $this->handleUpload((int)$id, (int)$replyId);
        }

        $this->redirect("/tickets/{$id}", 'Resposta adicionada.');
    }

    public function updateStatus(string $id): void
    {
        Auth::requireLogin();
        $status = $this->input('status');
        $tid = Auth::tenantId();

        // Check if it's a custom status (format: custom_123)
        if (str_starts_with($status, 'custom_')) {
            $customId = (int)str_replace('custom_', '', $status);
            $customStatus = null;
            try { $customStatus = Database::fetch("SELECT * FROM ticket_statuses WHERE id = ? AND tenant_id = ?", [$customId, $tid]); } catch (\Throwable $e) {}

            if ($customStatus) {
                $updateData = ['custom_status_id' => $customId];
                try {
                    Database::update('tickets', $updateData, 'id = ? AND tenant_id = ?', [(int)$id, $tid]);
                } catch (\Throwable $e) {
                    // If custom_status_id column doesn't exist, just log it
                }

                $old = null;
                try { $old = Database::fetch("SELECT status FROM tickets WHERE id = ?", [(int)$id]); } catch (\Throwable $e) {}

                Database::insert('activity_log', [
                    'tenant_id' => $tid,
                    'ticket_id' => (int)$id,
                    'user_id' => Auth::id(),
                    'action' => 'status_changed',
                    'old_value' => $old->status ?? '',
                    'new_value' => $customStatus->name,
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                ]);

                $this->redirect("/tickets/{$id}", 'Status alterado para: ' . $customStatus->name);
                return;
            }
        }

        // Standard status
        $this->changeStatus((int)$id, $status);
        $this->redirect("/tickets/{$id}", 'Status atualizado.');
    }

    public function assign(string $id): void
    {
        Auth::requireLogin();
        $agentId = $this->input('assigned_to');

        $updateData = ['assigned_to' => $agentId ?: null];
        if ($agentId) {
            $updateData['status'] = 'open';
        }

        Database::update('tickets', $updateData, 'id = ? AND tenant_id = ?', [(int)$id, Auth::tenantId()]);

        $agentName = $agentId ? Database::fetch("SELECT name FROM users WHERE id = ?", [$agentId])->name : 'Ninguém';

        Database::insert('activity_log', [
            'tenant_id' => Auth::tenantId(),
            'ticket_id' => (int)$id,
            'user_id' => Auth::id(),
            'action' => 'ticket_assigned',
            'description' => "Atribuído para: {$agentName}",
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        $this->redirect("/tickets/{$id}", 'Chamado atribuído.');
    }

    public function transfer(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();
        $assignedTo = $this->input('assigned_to') ?: null;
        $departmentId = $this->input('department_id') ?: null;

        $updateData = [];
        if ($assignedTo !== null) {
            $updateData['assigned_to'] = $assignedTo ?: null;
            if ($assignedTo) $updateData['status'] = 'open';
        }
        if ($departmentId) {
            $updateData['department_id'] = (int)$departmentId;
        }

        if (!empty($updateData)) {
            Database::update('tickets', $updateData, 'id = ? AND tenant_id = ?', [(int)$id, $tid]);

            try {
                $agentName = $assignedTo ? (Database::fetch("SELECT name FROM users WHERE id = ?", [(int)$assignedTo])->name ?? '?') : 'Nenhum';
                $deptName = $departmentId ? (Database::fetch("SELECT name FROM departments WHERE id = ?", [(int)$departmentId])->name ?? '?') : '';
                Database::insert('activity_log', [
                    'tenant_id' => $tid,
                    'ticket_id' => (int)$id,
                    'user_id' => Auth::id(),
                    'action' => 'ticket_transferred',
                    'description' => "Transferido para: {$agentName}" . ($deptName ? " / Dept: {$deptName}" : ''),
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                ]);
            } catch (\Throwable $e) {}
        }

        $this->redirect("/tickets/{$id}", 'Chamado transferido.');
    }

    public function updatePriority(string $id): void
    {
        Auth::requireLogin();
        $priority = $this->input('priority');
        $old = Database::fetch("SELECT priority FROM tickets WHERE id = ?", [(int)$id]);

        Database::update('tickets', ['priority' => $priority], 'id = ? AND tenant_id = ?', [(int)$id, Auth::tenantId()]);

        Database::insert('activity_log', [
            'tenant_id' => Auth::tenantId(),
            'ticket_id' => (int)$id,
            'user_id' => Auth::id(),
            'action' => 'priority_changed',
            'old_value' => $old->priority,
            'new_value' => $priority,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        $this->redirect("/tickets/{$id}", 'Prioridade atualizada.');
    }

    public function changelog(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $ticket = Database::fetch(
            "SELECT t.ticket_number, t.subject, t.id FROM tickets t WHERE t.id = ? AND t.tenant_id = ?",
            [(int)$id, $tid]
        );
        if (!$ticket) { $this->redirect('/tickets', 'Chamado nao encontrado.', 'danger'); return; }

        $logs = Database::fetchAll(
            "SELECT al.*, u.name as user_name FROM activity_log al
             LEFT JOIN users u ON al.user_id = u.id
             WHERE al.ticket_id = ? ORDER BY al.created_at DESC",
            [(int)$id]
        );

        // Map action to field name for display
        foreach ($logs as &$log) {
            $log->field = match($log->action ?? '') {
                'status_changed' => 'Status',
                'priority_changed' => 'Prioridade',
                'ticket_assigned' => 'Atendente',
                'department_changed' => 'Departamento',
                'category_changed' => 'Categoria',
                'deadline_changed' => 'Deadline',
                default => $log->action ?? 'Outro',
            };
        }

        $this->view('tickets/changelog', compact('ticket', 'logs'));
    }

    public function edit(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $ticket = Database::fetch(
            "SELECT t.* FROM tickets t WHERE t.id = ? AND t.tenant_id = ?",
            [(int)$id, $tid]
        );
        if (!$ticket) { $this->redirect('/tickets', 'Chamado nao encontrado.', 'danger'); return; }

        $departments = Database::fetchAll("SELECT * FROM departments WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $clients = Database::fetchAll("SELECT * FROM clients WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $agents = Database::fetchAll("SELECT * FROM users WHERE tenant_id = ? AND is_active = 1 AND role IN ('superadmin','admin','agent','partner_admin') ORDER BY name", [$tid]);
        $categories = Database::fetchAll("SELECT * FROM categories WHERE tenant_id = ? AND is_active = 1 ORDER BY name", [$tid]);
        $organizations = [];
        try { $organizations = Database::fetchAll("SELECT * FROM organizations WHERE tenant_id = ? ORDER BY name", [$tid]); } catch (\Throwable $e) {}

        // Load client info if ticket has a client
        $clientInfo = null;
        if (!empty($ticket->client_id)) {
            try {
                $clientInfo = Database::fetch("SELECT c.*, o.name as org_name FROM clients c LEFT JOIN organizations o ON c.organization_id = o.id WHERE c.id = ?", [(int)$ticket->client_id]);
            } catch (\Throwable $e) {}
        }

        $this->view('tickets/edit', compact('ticket', 'departments', 'clients', 'agents', 'categories', 'organizations', 'clientInfo'));
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $old = Database::fetch("SELECT * FROM tickets WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$old) { $this->redirect('/tickets', 'Chamado nao encontrado.', 'danger'); return; }

        $data = [
            'subject' => $this->input('subject'),
            'description' => $this->input('description') ?? $old->description,
            'department_id' => (int)$this->input('department_id'),
            'category_id' => $this->input('category_id') ?: null,
            'client_id' => $this->input('client_id') ?: null,
            'assigned_to' => $this->input('assigned_to') ?: null,
            'priority' => $this->input('priority', $old->priority),
            'deadline' => $this->input('deadline') ?: null,
            'scheduled_at' => $this->input('scheduled_at') ?: null,
        ];

        Database::update('tickets', $data, 'id = ? AND tenant_id = ?', [(int)$id, $tid]);

        // Log changes
        $fields = ['assigned_to' => 'Atendente', 'priority' => 'Prioridade', 'department_id' => 'Departamento', 'category_id' => 'Categoria'];
        foreach ($fields as $field => $label) {
            if (($old->$field ?? '') != ($data[$field] ?? '')) {
                Database::insert('activity_log', [
                    'tenant_id' => $tid,
                    'ticket_id' => (int)$id,
                    'user_id' => Auth::id(),
                    'action' => str_replace('_id', '', $field) . '_changed',
                    'old_value' => $old->$field ?? 'Nao Disponivel',
                    'new_value' => $data[$field] ?? 'Nao Disponivel',
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                ]);
            }
        }

        $this->redirect("/tickets/{$id}", 'Chamado atualizado.');
    }

    public function delete(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        Database::query("DELETE FROM tickets WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);

        $this->redirect('/tickets', 'Chamado excluido com sucesso.');
    }

    public function printView(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $ticket = Database::fetch(
            "SELECT t.*, c.name as client_name, c.email as client_email,
                    d.name as department_name, u.name as agent_name, o.name as org_name,
                    cat.name as category_name
             FROM tickets t
             LEFT JOIN clients c ON t.client_id = c.id
             LEFT JOIN departments d ON t.department_id = d.id
             LEFT JOIN users u ON t.assigned_to = u.id
             LEFT JOIN organizations o ON t.organization_id = o.id
             LEFT JOIN categories cat ON t.category_id = cat.id
             WHERE t.id = ? AND t.tenant_id = ?",
            [(int)$id, $tid]
        );

        $replies = Database::fetchAll(
            "SELECT r.*, u.name as user_name, u.avatar_url as user_avatar, cl.name as client_name FROM ticket_replies r
             LEFT JOIN users u ON r.user_id = u.id LEFT JOIN clients cl ON r.client_id = cl.id
             WHERE r.ticket_id = ? ORDER BY r.created_at ASC",
            [(int)$id]
        );

        // Simple print view
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Chamado #' . e($ticket->ticket_number) . '</title>';
        echo '<style>body{font-family:Arial;padding:20px;font-size:13px}h1{font-size:18px}.msg{border:1px solid #ddd;padding:12px;margin:8px 0;border-radius:4px}.meta{color:#666;font-size:12px}table{border-collapse:collapse}td,th{border:1px solid #ddd;padding:6px;text-align:left;font-size:12px}</style></head><body>';
        echo '<h1>Chamado #' . e($ticket->ticket_number) . ' - ' . e($ticket->subject) . '</h1>';
        echo '<table><tr><td><b>Cliente:</b></td><td>' . e($ticket->client_name ?? 'N/A') . '</td><td><b>Dept:</b></td><td>' . e($ticket->department_name ?? '') . '</td></tr>';
        echo '<tr><td><b>Prioridade:</b></td><td>' . e($ticket->priority) . '</td><td><b>Status:</b></td><td>' . e($ticket->status) . '</td></tr>';
        echo '<tr><td><b>Criado:</b></td><td>' . e($ticket->created_at) . '</td><td><b>Atendente:</b></td><td>' . e($ticket->agent_name ?? 'N/A') . '</td></tr></table>';
        echo '<h2>Mensagens</h2>';
        echo '<div class="msg"><b>Descrição original:</b><br>' . nl2br(e($ticket->description ?? '')) . '</div>';
        foreach ($replies as $r) {
            echo '<div class="msg"><span class="meta">' . e($r->user_name ?? $r->client_name ?? 'Sistema') . ' - ' . e($r->created_at) . '</span><br>' . nl2br(e($r->message)) . '</div>';
        }
        echo '<script>window.print()</script></body></html>';
        exit;
    }

    private function changeStatus(int $ticketId, string $status): void
    {
        $old = Database::fetch("SELECT status FROM tickets WHERE id = ?", [$ticketId]);
        $data = ['status' => $status];

        if (in_array($status, ['resolved', 'closed'])) {
            $data['resolved_at'] = date('Y-m-d H:i:s');
        }
        if ($status === 'closed') {
            $data['closed_at'] = date('Y-m-d H:i:s');
        }

        Database::update('tickets', $data, 'id = ? AND tenant_id = ?', [$ticketId, Auth::tenantId()]);

        Database::insert('activity_log', [
            'tenant_id' => Auth::tenantId(),
            'ticket_id' => $ticketId,
            'user_id' => Auth::id(),
            'action' => 'status_changed',
            'old_value' => $old->status ?? '',
            'new_value' => $status,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    private function handleUpload(int $ticketId, int $replyId = null): void
    {
        if (empty($_FILES['attachment']['name'])) return;

        $config = require __DIR__ . '/../config/config.php';

        $result = StorageManager::uploadFile(
            $_FILES['attachment'],
            'public/uploads/attachments',
            $config['upload']['allowed_types'],
            $config['upload']['max_size']
        );

        if ($result['success']) {
            Database::insert('attachments', [
                'ticket_id' => $ticketId,
                'reply_id' => $replyId,
                'filename' => $result['filename'],
                'original_name' => $_FILES['attachment']['name'],
                'mime_type' => $_FILES['attachment']['type'],
                'size' => $_FILES['attachment']['size'],
                'path' => $result['path'],
            ]);
        } else {
            // Registra o erro mas não bloqueia o ticket/resposta
            StorageManager::logError('TICKET_UPLOAD_FAIL', "Ticket #{$ticketId}: " . ($result['error'] ?? 'Erro desconhecido'));
            // Salva aviso na sessão para o usuário
            if ($result['error']) {
                $_SESSION['flash'] = [
                    'message' => 'Chamado salvo, mas o anexo falhou: ' . $result['error'],
                    'type' => 'warning'
                ];
            }
        }
    }
}
