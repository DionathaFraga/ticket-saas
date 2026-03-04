<?php
namespace Controllers;

use Core\{Controller, Auth, Database};

class ReportController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $this->view('reports/index');
    }

    public function basic(): void
    {
        Auth::requireLogin();
        $this->view('reports/basic');
    }

    public function custom(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();
        $reports = Database::fetchAll("SELECT * FROM tenant_settings WHERE tenant_id = ? AND `key` LIKE 'report_%'", [$tid]);
        $this->view('reports/custom', compact('reports'));
    }

    public function charts(): void
    {
        Auth::requireLogin();
        $this->view('reports/charts');
    }

    public function export(): void
    {
        Auth::requireLogin();
        $this->view('reports/export');
    }

    public function getData(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();
        $type = $this->input('type', 'tickets_by_status');
        $from = $this->input('from', date('Y-m-01'));
        $to = $this->input('to', date('Y-m-d'));

        switch ($type) {
            case 'tickets_by_status':
                $data = Database::fetchAll(
                    "SELECT status, COUNT(*) as total FROM tickets 
                     WHERE tenant_id = ? AND created_at BETWEEN ? AND ? GROUP BY status",
                    [$tid, $from, $to . ' 23:59:59']
                );
                break;

            case 'tickets_by_priority':
                $data = Database::fetchAll(
                    "SELECT priority, COUNT(*) as total FROM tickets 
                     WHERE tenant_id = ? AND created_at BETWEEN ? AND ? GROUP BY priority",
                    [$tid, $from, $to . ' 23:59:59']
                );
                break;

            case 'tickets_by_department':
                $data = Database::fetchAll(
                    "SELECT d.name, COUNT(*) as total FROM tickets t
                     JOIN departments d ON t.department_id = d.id
                     WHERE t.tenant_id = ? AND t.created_at BETWEEN ? AND ? 
                     GROUP BY d.name ORDER BY total DESC",
                    [$tid, $from, $to . ' 23:59:59']
                );
                break;

            case 'tickets_by_agent':
                $data = Database::fetchAll(
                    "SELECT COALESCE(u.name, 'Sem atendente') as name, COUNT(*) as total FROM tickets t
                     LEFT JOIN users u ON t.assigned_to = u.id
                     WHERE t.tenant_id = ? AND t.created_at BETWEEN ? AND ? 
                     GROUP BY u.name ORDER BY total DESC",
                    [$tid, $from, $to . ' 23:59:59']
                );
                break;

            case 'tickets_timeline':
                $data = Database::fetchAll(
                    "SELECT DATE(created_at) as date, COUNT(*) as created,
                            SUM(CASE WHEN status IN ('resolved','closed') THEN 1 ELSE 0 END) as resolved
                     FROM tickets WHERE tenant_id = ? AND created_at BETWEEN ? AND ?
                     GROUP BY DATE(created_at) ORDER BY date",
                    [$tid, $from, $to . ' 23:59:59']
                );
                break;

            case 'client_stats':
                $data = Database::fetchAll(
                    "SELECT c.name, COUNT(t.id) as total FROM clients c
                     LEFT JOIN tickets t ON t.client_id = c.id AND t.created_at BETWEEN ? AND ?
                     WHERE c.tenant_id = ? GROUP BY c.id ORDER BY total DESC LIMIT 20",
                    [$from, $to . ' 23:59:59', $tid]
                );
                break;

            case 'sla_compliance':
                $data = Database::fetchAll(
                    "SELECT sla_status, COUNT(*) as total FROM tickets 
                     WHERE tenant_id = ? AND created_at BETWEEN ? AND ? AND deadline IS NOT NULL
                     GROUP BY sla_status",
                    [$tid, $from, $to . ' 23:59:59']
                );
                break;

            default:
                $data = [];
        }

        $this->json(['data' => $data, 'type' => $type, 'from' => $from, 'to' => $to]);
    }
}
