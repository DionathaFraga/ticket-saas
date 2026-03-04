<?php
namespace Controllers;

use Core\{Controller, Auth, Database, Tenant};

class DashboardController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        // Stats - all wrapped in try-catch for safety
        $stats = [
            'new_tickets' => 0, 'open_tickets' => 0, 'awaiting_client' => 0,
            'resolved_today' => 0, 'total_open' => 0, 'awaiting_team' => 0,
            'linked_new' => 0, 'total_clients' => 0, 'replied' => 0,
            'open_team' => 0, 'internal_escalated_replied' => 0,
        ];

        try {
            $stats['new_tickets'] = Database::count('tickets', 'tenant_id = ? AND status = "new"', [$tid]);
            $stats['open_tickets'] = Database::count('tickets', 'tenant_id = ? AND status IN ("open","pending","awaiting_agent")', [$tid]);
            $stats['awaiting_client'] = Database::count('tickets', 'tenant_id = ? AND status = "awaiting_client"', [$tid]);
            $stats['total_open'] = Database::count('tickets', 'tenant_id = ? AND status NOT IN ("closed","cancelled","resolved")', [$tid]);
            $stats['total_clients'] = Database::count('clients', 'tenant_id = ?', [$tid]);
            $stats['replied'] = Database::count('tickets', 'tenant_id = ? AND status = "awaiting_client"', [$tid]);
        } catch (\Throwable $e) {}

        try {
            $stats['resolved_today'] = Database::count('tickets', 'tenant_id = ? AND status IN ("resolved","closed") AND DATE(resolved_at) = CURDATE()', [$tid]);
        } catch (\Throwable $e) {}

        try {
            $stats['awaiting_team'] = Database::count('tickets', 'tenant_id = ? AND status IN ("new","open","awaiting_agent") AND (assigned_to IS NULL OR assigned_to = 0)', [$tid]);
            $stats['linked_new'] = Database::count('tickets', 'tenant_id = ? AND status = "new" AND assigned_to IS NOT NULL AND assigned_to != 0', [$tid]);
            $stats['open_team'] = Database::count('tickets', 'tenant_id = ? AND status NOT IN ("closed","cancelled","resolved") AND assigned_to IS NOT NULL AND assigned_to != 0', [$tid]);
        } catch (\Throwable $e) {}

        try {
            $stats['internal_escalated_replied'] = Database::count('tickets', 'tenant_id = ? AND status = "awaiting_client" AND (is_internal = 1 OR is_escalated = 1)', [$tid]);
        } catch (\Throwable $e) {
            try {
                $stats['internal_escalated_replied'] = Database::count('tickets', 'tenant_id = ? AND status = "awaiting_client" AND is_internal = 1', [$tid]);
            } catch (\Throwable $e2) {}
        }

        $baseJoin = "SELECT t.*, c.name as client_name, d.name as department_name, u.name as agent_name
             FROM tickets t 
             LEFT JOIN clients c ON t.client_id = c.id
             LEFT JOIN departments d ON t.department_id = d.id
             LEFT JOIN users u ON t.assigned_to = u.id
             WHERE t.tenant_id = ?";

        $awaitingAgent = [];
        $repliedTickets = [];
        $linkedNew = [];
        $openTickets = [];
        $openTeam = [];
        $awaitingTeam = [];
        $internalEscalatedReplied = [];
        $recentTickets = [];

        try {
            $awaitingAgent = Database::fetchAll(
                "$baseJoin AND t.status = 'new' AND (t.assigned_to IS NULL OR t.assigned_to = 0)
                 ORDER BY t.created_at DESC LIMIT 20", [$tid]);
        } catch (\Throwable $e) {}

        try {
            $repliedTickets = Database::fetchAll(
                "$baseJoin AND t.status = 'awaiting_client'
                 ORDER BY t.updated_at DESC LIMIT 20", [$tid]);
        } catch (\Throwable $e) {}

        try {
            $linkedNew = Database::fetchAll(
                "$baseJoin AND t.status = 'new' AND t.assigned_to IS NOT NULL AND t.assigned_to != 0
                 ORDER BY t.created_at DESC LIMIT 20", [$tid]);
        } catch (\Throwable $e) {}

        try {
            $openTickets = Database::fetchAll(
                "$baseJoin AND t.status NOT IN ('closed','cancelled','resolved')
                 ORDER BY t.updated_at DESC LIMIT 20", [$tid]);
        } catch (\Throwable $e) {}

        try {
            $openTeam = Database::fetchAll(
                "$baseJoin AND t.status NOT IN ('closed','cancelled','resolved') AND t.assigned_to IS NOT NULL AND t.assigned_to != 0
                 ORDER BY t.updated_at DESC LIMIT 20", [$tid]);
        } catch (\Throwable $e) {}

        try {
            $awaitingTeam = Database::fetchAll(
                "$baseJoin AND t.status IN ('new','open','awaiting_agent') AND (t.assigned_to IS NULL OR t.assigned_to = 0)
                 ORDER BY t.updated_at DESC LIMIT 20", [$tid]);
        } catch (\Throwable $e) {}

        try {
            $internalEscalatedReplied = Database::fetchAll(
                "$baseJoin AND t.status = 'awaiting_client' AND (t.is_internal = 1 OR t.is_escalated = 1)
                 ORDER BY t.updated_at DESC LIMIT 20", [$tid]);
        } catch (\Throwable $e) {
            try {
                $internalEscalatedReplied = Database::fetchAll(
                    "$baseJoin AND t.status = 'awaiting_client' AND t.is_internal = 1
                     ORDER BY t.updated_at DESC LIMIT 20", [$tid]);
            } catch (\Throwable $e2) {}
        }

        try {
            $recentTickets = Database::fetchAll(
                "$baseJoin ORDER BY t.updated_at DESC LIMIT 10", [$tid]);
        } catch (\Throwable $e) {}

        // Partner stats (if superadmin or partner)
        $partnerStats = null;
        if (Auth::isSuperAdmin()) {
            try {
                $partnerStats = [
                    'total_tenants' => Database::count('tenants', '1=1'),
                    'active_licenses' => Database::count('licenses', 'status = "active"'),
                    'total_partners' => Database::count('tenants', 'type = "partner"'),
                ];
            } catch (\Throwable $e) {
                $partnerStats = null;
            }
        }

        $this->view('dashboard/index', compact('stats', 'awaitingAgent', 'repliedTickets', 'linkedNew', 'openTickets', 'openTeam', 'awaitingTeam', 'internalEscalatedReplied', 'recentTickets', 'partnerStats'));
    }

    public function chartData(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();
        $days = (int)($this->input('days', 7));

        // Build complete date list for the range
        $dates = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $dates[date('Y-m-d', strtotime("-{$i} days"))] = 0;
        }

        $createdData = Database::fetchAll(
            "SELECT DATE(created_at) as date, COUNT(*) as total 
             FROM tickets WHERE tenant_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             GROUP BY DATE(created_at) ORDER BY date",
            [$tid, $days]
        );

        $resolvedData = Database::fetchAll(
            "SELECT DATE(COALESCE(resolved_at, updated_at)) as date, COUNT(*) as total 
             FROM tickets WHERE tenant_id = ? AND status IN ('resolved','closed') 
             AND updated_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             GROUP BY DATE(COALESCE(resolved_at, updated_at)) ORDER BY date",
            [$tid, $days]
        );

        // Fill in missing dates
        $created = $dates;
        foreach ($createdData as $row) {
            if (isset($created[$row->date])) $created[$row->date] = (int)$row->total;
        }
        $resolved = $dates;
        foreach ($resolvedData as $row) {
            if (isset($resolved[$row->date])) $resolved[$row->date] = (int)$row->total;
        }

        // Convert to array format
        $createdArr = [];
        foreach ($created as $d => $t) { $createdArr[] = ['date' => $d, 'total' => $t]; }
        $resolvedArr = [];
        foreach ($resolved as $d => $t) { $resolvedArr[] = ['date' => $d, 'total' => $t]; }

        $this->json(['created' => $createdArr, 'resolved' => $resolvedArr]);
    }
}
