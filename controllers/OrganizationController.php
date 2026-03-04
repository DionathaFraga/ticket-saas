<?php
namespace Controllers;

use Core\{Controller, Auth, Database};

class OrganizationController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $orgs = Database::fetchAll(
            "SELECT o.*, (SELECT COUNT(*) FROM clients c WHERE c.organization_id = o.id) as client_count
             FROM organizations o WHERE o.tenant_id = ? ORDER BY o.name",
            [Auth::tenantId()]
        );
        $this->view('organizations/index', compact('orgs'));
    }

    public function create(): void
    {
        Auth::requireLogin();
        $this->view('organizations/form', ['org' => null, 'availableClients' => [], 'managers' => []]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        $data = $this->validate(['name' => 'required|min:2']);

        Database::insert('organizations', [
            'tenant_id' => Auth::tenantId(),
            'name' => $data['name'],
            'email' => $this->input('email'),
            'phone' => $this->input('phone'),
            'website' => $this->input('website'),
            'cnpj' => $this->input('cnpj'),
            'address' => $this->input('address'),
            'notes' => $this->input('notes'),
            'managers_see_members' => $this->input('managers_see_members') ? 1 : 0,
            'members_see_others' => $this->input('members_see_others') ? 1 : 0,
        ]);

        $this->redirect('/organizations', 'Organização criada!');
    }

    public function edit(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();
        $org = Database::fetch("SELECT * FROM organizations WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$org) $this->redirect('/organizations', 'Nao encontrada.', 'danger');

        // Load managers
        $managers = $this->getManagers((int)$id);
        $managerIds = array_map(fn($m) => $m->client_id, $managers);

        // Load available clients (not already managers)
        $availableClients = Database::fetchAll(
            "SELECT id, name, email FROM clients WHERE tenant_id = ? ORDER BY name",
            [$tid]
        );

        // Filter out existing managers
        if (!empty($managerIds)) {
            $availableClients = array_filter($availableClients, fn($c) => !in_array($c->id, $managerIds));
            $availableClients = array_values($availableClients);
        }

        $this->view('organizations/form', compact('org', 'availableClients', 'managers'));
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        $data = $this->validate(['name' => 'required|min:2']);

        Database::update('organizations', [
            'name' => $data['name'],
            'email' => $this->input('email'),
            'phone' => $this->input('phone'),
            'website' => $this->input('website'),
            'cnpj' => $this->input('cnpj'),
            'address' => $this->input('address'),
            'notes' => $this->input('notes'),
            'managers_see_members' => $this->input('managers_see_members') ? 1 : 0,
            'members_see_others' => $this->input('members_see_others') ? 1 : 0,
        ], 'id = ? AND tenant_id = ?', [(int)$id, Auth::tenantId()]);

        $this->redirect('/organizations/' . $id . '/edit', 'Organização atualizada!');
    }

    public function delete(string $id): void
    {
        Auth::requireLogin();
        Database::delete('organizations', 'id = ? AND tenant_id = ?', [(int)$id, Auth::tenantId()]);
        $this->redirect('/organizations', 'Organização excluida!');
    }

    public function managers(string $id): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        // Verify org belongs to tenant
        $org = Database::fetch("SELECT id FROM organizations WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
        if (!$org) { $this->json(['success' => false, 'error' => 'Nao encontrada'], 404); return; }

        $action = $this->input('action');
        $clientId = (int)$this->input('client_id');

        if ($action === 'add' && $clientId) {
            try {
                Database::insert('organization_managers', [
                    'organization_id' => (int)$id,
                    'client_id' => $clientId,
                ]);
                $this->json(['success' => true]);
            } catch (\Throwable $e) {
                $this->json(['success' => false, 'error' => $e->getMessage()]);
            }
        } elseif ($action === 'remove' && $clientId) {
            Database::delete('organization_managers', 'organization_id = ? AND client_id = ?', [(int)$id, $clientId]);
            $this->json(['success' => true]);
        } else {
            $this->json(['success' => false, 'error' => 'Acao invalida']);
        }
    }

    private function getManagers(int $orgId): array
    {
        try {
            return Database::fetchAll(
                "SELECT om.*, c.name as client_name, c.email as client_email
                 FROM organization_managers om
                 JOIN clients c ON om.client_id = c.id
                 WHERE om.organization_id = ?
                 ORDER BY c.name",
                [$orgId]
            );
        } catch (\Throwable $e) {
            return []; // Table may not exist yet
        }
    }
}
