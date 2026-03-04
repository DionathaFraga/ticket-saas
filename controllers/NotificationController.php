<?php
namespace Controllers;

use Core\{Controller, Auth, Database};

class NotificationController extends Controller
{
    public function markRead(): void
    {
        Auth::requireLogin();
        $id = $this->input('id');
        if ($id) {
            Database::update('notifications', ['is_read' => 1], 'id = ? AND user_id = ?', [(int)$id, Auth::id()]);
        } else {
            Database::update('notifications', ['is_read' => 1], 'user_id = ? AND is_read = 0', [Auth::id()]);
        }
        $this->json(['success' => true]);
    }

    public function getJson(): void
    {
        Auth::requireLogin();
        $notifications = Database::fetchAll(
            "SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 20",
            [Auth::id()]
        );
        $this->json(['notifications' => $notifications, 'count' => count($notifications)]);
    }
}
