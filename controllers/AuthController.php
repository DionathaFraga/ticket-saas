<?php
namespace Controllers;

use Core\{Controller, Auth, Database};

class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        $this->view('auth/login', ['noLayout' => true]);
    }

    public function login(): void
    {
        $email = $this->input('email');
        $password = $this->input('password');

        if (!$email || !$password) {
            $_SESSION['flash'] = ['message' => 'Preencha todos os campos.', 'type' => 'danger'];
            $this->redirect('/login');
        }

        if (Auth::attempt($email, $password)) {
            $this->redirect('/dashboard');
        }

        // Only set generic message if Auth::attempt didn't set a specific one
        if (empty($_SESSION['flash'])) {
            $_SESSION['flash'] = ['message' => 'Email ou senha inválidos.', 'type' => 'danger'];
        }
        $this->redirect('/login');
    }

    public function logout(): void
    {
        Auth::logout();
        session_start();
        $this->redirect('/login', 'Você saiu do sistema.');
    }

    public function registerForm(): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        $plans = Database::fetchAll("SELECT * FROM plans WHERE is_active = 1 AND slug != 'partner' ORDER BY price_monthly");
        $this->view('auth/register', ['noLayout' => true, 'plans' => $plans]);
    }

    public function register(): void
    {
        $data = $this->validate([
            'company_name' => 'required|min:3|max:200',
            'name' => 'required|min:3|max:200',
            'email' => 'required|email',
            'password' => 'required|min:6',
            'plan_id' => 'required',
        ]);

        // Check if email exists
        $exists = Database::fetch("SELECT id FROM users WHERE email = ?", [$data['email']]);
        if ($exists) {
            $_SESSION['flash'] = ['message' => 'Este email já está em uso.', 'type' => 'danger'];
            $this->redirect('/register');
        }

        try {
            $tenantId = \Core\Tenant::create([
                'name' => $data['company_name'],
                'type' => 'client',
                'plan_id' => (int) $data['plan_id'],
                'admin_name' => $data['name'],
                'admin_email' => $data['email'],
                'admin_password' => $data['password'],
            ]);

            Auth::attempt($data['email'], $data['password']);
            $this->redirect('/dashboard', 'Conta criada com sucesso! Bem-vindo!');
        } catch (\Exception $e) {
            $_SESSION['flash'] = ['message' => 'Erro ao criar conta: ' . $e->getMessage(), 'type' => 'danger'];
            $this->redirect('/register');
        }
    }
}
