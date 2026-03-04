<?php
/**
 * Helper functions
 */

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function old(string $field, string $default = ''): string {
    return e($_SESSION['old'][$field] ?? $default);
}

function flash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function errors(string $field = ''): ?string {
    $errors = $_SESSION['errors'] ?? [];
    if ($field) return $errors[$field] ?? null;
    unset($_SESSION['errors']);
    return implode('<br>', $errors);
}

function formatDate(?string $date, string $format = 'd/m/Y H:i'): string {
    if (!$date) return '-';
    return date($format, strtotime($date));
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'agora';
    if ($diff < 3600) return floor($diff / 60) . 'min atrás';
    if ($diff < 86400) return floor($diff / 3600) . 'h atrás';
    if ($diff < 604800) return floor($diff / 86400) . 'd atrás';
    return formatDate($datetime, 'd/m/Y');
}

function priorityBadge(string $priority): string {
    $map = [
        'baixa' => '<span class="badge badge-priority-low">BAIXA</span>',
        'normal' => '<span class="badge badge-priority-normal">NORMAL</span>',
        'alta' => '<span class="badge badge-priority-high">ALTA</span>',
        'urgente' => '<span class="badge badge-priority-urgent">URGENTE</span>',
    ];
    return $map[$priority] ?? $priority;
}

function statusBadge(string $status): string {
    $map = [
        'new' => ['Novo', 'info'],
        'open' => ['Aberto', 'primary'],
        'pending' => ['Pendente', 'warning'],
        'awaiting_client' => ['Aguardando Cliente', 'secondary'],
        'awaiting_agent' => ['Aguardando Atendente', 'warning'],
        'on_hold' => ['Em Espera', 'secondary'],
        'resolved' => ['Resolvido', 'success'],
        'closed' => ['Finalizado', 'dark'],
        'cancelled' => ['Cancelado', 'danger'],
    ];
    $info = $map[$status] ?? [$status, 'secondary'];
    return '<span class="badge bg-' . $info[1] . '">' . $info[0] . '</span>';
}

function slaBadge(string $slaStatus): string {
    $map = [
        'within' => '<span class="badge bg-success">No Prazo</span>',
        'warning' => '<span class="badge bg-warning">Atenção</span>',
        'breached' => '<span class="badge bg-danger">Vencido</span>',
    ];
    return $map[$slaStatus] ?? '';
}

function generateTicketNumber(): string {
    return '#' . date('ymd') . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
}

function generateLicenseKey(): string {
    $segments = [];
    for ($i = 0; $i < 4; $i++) {
        $segments[] = strtoupper(substr(md5(random_bytes(16)), 0, 5));
    }
    return implode('-', $segments);
}

function paginate(int $total, int $perPage = 20, int $currentPage = 1): object {
    $totalPages = max(1, ceil($total / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;

    return (object)[
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
    ];
}

function paginationHtml(object $pagination, string $baseUrl = ''): string {
    if ($pagination->total_pages <= 1) return '';

    $html = '<nav><ul class="pagination">';
    if ($pagination->has_prev) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($pagination->current_page - 1) . '">&laquo;</a></li>';
    }
    for ($i = max(1, $pagination->current_page - 2); $i <= min($pagination->total_pages, $pagination->current_page + 2); $i++) {
        $active = $i === $pagination->current_page ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a></li>';
    }
    if ($pagination->has_next) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($pagination->current_page + 1) . '">&raquo;</a></li>';
    }
    $html .= '</ul></nav>';
    return $html;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function verify_csrf(): bool {
    $token = $_POST['_csrf'] ?? '';
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}
