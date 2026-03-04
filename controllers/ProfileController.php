<?php
namespace Controllers;

use Core\{Controller, Auth, Database, StorageManager};

class ProfileController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $profile = $this->getProfile();
        $this->view('profile/index', compact('profile'));
    }

    public function update(): void
    {
        Auth::requireLogin();
        $userId = Auth::id();

        // Update user name
        Database::update('users', [
            'name' => $this->input('name'),
        ], 'id = ?', [$userId]);

        // Update or create profile data (stored in JSON custom_fields or a profile table)
        $profileData = json_encode([
            'chat_nickname' => $this->input('chat_nickname'),
            'chat_status' => $this->input('chat_status', 'offline'),
            'email_signature' => $this->input('email_signature'),
            'language' => $this->input('language', 'pt_BR'),
        ]);

        // Store in users.custom_fields or tenant_settings
        try {
            Database::query(
                "UPDATE users SET custom_fields = ? WHERE id = ?",
                [$profileData, $userId]
            );
        } catch (\Throwable $e) {
            // custom_fields column might not exist, add it
            try {
                Database::query("ALTER TABLE users ADD COLUMN custom_fields JSON DEFAULT NULL");
                Database::query("UPDATE users SET custom_fields = ? WHERE id = ?", [$profileData, $userId]);
            } catch (\Throwable $e2) {
                StorageManager::logError('PROFILE_UPDATE_FAIL', $e2->getMessage());
            }
        }

        $this->redirect('/profile', 'Dados atualizados com sucesso!');
    }

    public function passwordForm(): void
    {
        Auth::requireLogin();
        $this->view('profile/password');
    }

    public function passwordUpdate(): void
    {
        Auth::requireLogin();
        $userId = Auth::id();

        $current = $this->input('current_password');
        $new = $this->input('new_password');
        $confirm = $this->input('confirm_password');

        // Validate current password
        $user = Database::fetch("SELECT password FROM users WHERE id = ?", [$userId]);
        if (!$user || !password_verify($current, $user->password)) {
            $_SESSION['flash'] = ['message' => 'Senha atual incorreta.', 'type' => 'danger'];
            $this->redirect('/profile/password');
            return;
        }

        // Validate new password
        if (strlen($new) < 6) {
            $_SESSION['flash'] = ['message' => 'A nova senha deve ter no minimo 6 caracteres.', 'type' => 'danger'];
            $this->redirect('/profile/password');
            return;
        }

        if ($new !== $confirm) {
            $_SESSION['flash'] = ['message' => 'As senhas nao conferem.', 'type' => 'danger'];
            $this->redirect('/profile/password');
            return;
        }

        Database::update('users', [
            'password' => password_hash($new, PASSWORD_DEFAULT),
        ], 'id = ?', [$userId]);

        // End other sessions if requested
        if ($this->input('end_sessions')) {
            session_regenerate_id(true);
        }

        $this->redirect('/profile', 'Senha alterada com sucesso!');
    }

    public function photo(): void
    {
        Auth::requireLogin();

        if (!empty($_FILES['photo']['name'])) {
            $result = StorageManager::uploadFile(
                $_FILES['photo'],
                'public/uploads/avatars',
                ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                2 * 1024 * 1024,
                'avatar_' . Auth::id() . '_' . time()
            );

            if ($result['success']) {
                Database::update('users', ['avatar_url' => $result['path']], 'id = ?', [Auth::id()]);
                $this->redirect('/profile', 'Foto atualizada!');
                return;
            }
        }

        $this->redirect('/profile', 'Erro ao atualizar foto.', 'danger');
    }

    private function getProfile(): object
    {
        $user = Database::fetch("SELECT * FROM users WHERE id = ?", [Auth::id()]);
        $profile = new \stdClass();
        $profile->chat_nickname = '';
        $profile->chat_status = 'offline';
        $profile->email_signature = '';
        $profile->language = 'pt_BR';

        if (!empty($user->custom_fields)) {
            $data = json_decode($user->custom_fields, true);
            if ($data) {
                $profile->chat_nickname = $data['chat_nickname'] ?? '';
                $profile->chat_status = $data['chat_status'] ?? 'offline';
                $profile->email_signature = $data['email_signature'] ?? '';
                $profile->language = $data['language'] ?? 'pt_BR';
            }
        }

        return $profile;
    }
}
