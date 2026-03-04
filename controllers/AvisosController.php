<?php
namespace Controllers;

use Core\{Controller, Auth, Database};

class AvisosController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        $avisos = Database::fetchAll(
            "SELECT * FROM avisos WHERE tenant_id = ? ORDER BY created_at DESC",
            [$tid]
        );

        $this->view('avisos/index', compact('avisos'));
    }

    public function create(): void
    {
        Auth::requireLogin();
        $this->view('avisos/create');
    }

    public function store(): void
    {
        Auth::requireLogin();
        $tid = Auth::tenantId();

        Database::insert('avisos', [
            'tenant_id' => $tid,
            'summary' => $this->input('summary'),
            'message' => $this->input('message', ''),
            'recipients' => $this->input('recipients', 'all'),
            'is_active' => $this->input('show_message') ? 1 : 0,
            'display_until' => $this->input('display_until') ?: null,
            'created_by' => Auth::id(),
        ]);

        $this->redirect('/avisos', 'Aviso criado com sucesso!');
    }
}
