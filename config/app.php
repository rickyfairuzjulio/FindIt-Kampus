<?php
/**
 * FindIt - Application Configuration & Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    // Ensure session directory is writable
    $sessionSavePath = session_save_path();
    if (empty($sessionSavePath) || !@is_writable($sessionSavePath)) {
        $customSessionDir = dirname(__DIR__) . '/sessions';
        if (!is_dir($customSessionDir)) {
            @mkdir($customSessionDir, 0777, true);
        }
        if (is_dir($customSessionDir) && is_writable($customSessionDir)) {
            session_save_path($customSessionDir);
        }
    }
    @session_start();
}

require_once __DIR__ . '/database.php';

// Base URL helper
function baseUrl(string $path = ''): string {
    // Determine dynamically from script name / request
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // In Laragon, project is typically at http://localhost/FindIt or http://findit.test
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    // Normalize slashes
    $scriptDir = str_replace('\\', '/', $scriptDir);
    if ($scriptDir === '/' || $scriptDir === '.') {
        $scriptDir = '';
    }
    
    // Trim leading slash from path
    $path = ltrim($path, '/');
    
    // If path is empty, return directory
    if (empty($path)) {
        return rtrim($scriptDir, '/') ?: '/';
    }

    return ($scriptDir ? rtrim($scriptDir, '/') . '/' : '/') . $path;
}

// Current logged in user
function authUser() {
    if (!empty($_SESSION['user_id'])) {
        return $_SESSION['user'];
    }
    return null;
}

function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool {
    return !empty($_SESSION['user']) && !empty($_SESSION['user']['is_admin']);
}

function requireAdmin(): void {
    if (!isLoggedIn()) {
        setFlash('error', 'Akses ditolak. Silakan masuk menggunakan akun Petugas Satpam.');
        header('Location: ' . baseUrl('login.php?redirect=admin.php'));
        exit;
    }
    if (!isAdmin()) {
        setFlash('error', 'Akses ditolak. Halaman dan tindakan ini khusus untuk Petugas Satpam.');
        header('Location: ' . baseUrl('index.php'));
        exit;
    }
}

// CSRF Protection helpers
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

function verifyCsrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Flash message helpers
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'error', 'info', 'warning'
        'message' => $message
    ];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Format date in Indonesian
function formatDateIndo($dateStr, bool $withTime = false): string {
    if (empty($dateStr)) return '-';
    $time = strtotime($dateStr);
    if (!$time) return $dateStr;

    $months = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $d = date('j', $time);
    $m = $months[(int)date('n', $time)];
    $y = date('Y', $time);
    
    $result = "{$d} {$m} {$y}";
    if ($withTime) {
        $result .= ", " . date('H:i', $time) . " WIB";
    }
    return $result;
}

// Status badge styling helper
function renderStatusBadge(string $status, string $type = 'badge'): string {
    $classes = '';
    $dotColor = '';
    
    switch (strtolower(trim($status))) {
        case 'barang temuan':
        case 'temuan':
            $classes = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            $dotColor = 'bg-emerald-500';
            $label = 'Barang Temuan';
            break;
            
        case 'barang hilang':
        case 'hilang':
            $classes = 'bg-orange-50 text-orange-700 border-orange-200';
            $dotColor = 'bg-orange-500';
            $label = 'Barang Hilang';
            break;

        case 'menunggu verifikasi':
            $classes = 'bg-amber-50 text-amber-700 border-amber-200';
            $dotColor = 'bg-amber-500';
            $label = 'Menunggu Verifikasi';
            break;

        case 'sedang diproses':
            $classes = 'bg-blue-50 text-blue-700 border-blue-200';
            $dotColor = 'bg-blue-500';
            $label = 'Sedang Diproses';
            break;

        case 'klaim disetujui':
        case 'disetujui':
            $classes = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            $dotColor = 'bg-emerald-500';
            $label = 'Klaim Disetujui';
            break;

        case 'klaim ditolak':
        case 'ditolak':
            $classes = 'bg-red-50 text-red-700 border-red-200';
            $dotColor = 'bg-red-500';
            $label = 'Klaim Ditolak';
            break;

        case 'barang telah diambil':
        case 'selesai':
            $classes = 'bg-purple-50 text-purple-700 border-purple-200';
            $dotColor = 'bg-purple-500';
            $label = 'Barang Telah Diambil';
            break;

        case 'dibatalkan':
            $classes = 'bg-slate-100 text-slate-600 border-slate-200';
            $dotColor = 'bg-slate-400';
            $label = 'Dibatalkan';
            break;

        case 'dipublikasikan':
            $classes = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            $dotColor = 'bg-emerald-500';
            $label = 'Dipublikasikan';
            break;

        default:
            $classes = 'bg-slate-50 text-slate-700 border-slate-200';
            $dotColor = 'bg-slate-400';
            $label = htmlspecialchars($status);
            break;
    }

    return "<span class=\"inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border {$classes}\">
        <span class=\"w-1.5 h-1.5 rounded-full {$dotColor}\"></span>
        {$label}
    </span>";
}

// Generate code
function generateItemCode(string $type): string {
    $prefix = ($type === 'hilang') ? 'HLG' : 'FND';
    $yearMonth = date('ym');
    $rand = str_pad((string)mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    return "{$prefix}-{$yearMonth}-{$rand}";
}

function generateClaimCode(): string {
    $yearMonth = date('ym');
    $rand = str_pad((string)mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    return "CLM-{$yearMonth}-{$rand}";
}

// Handle file upload with server-side MIME & size validation
function handleUpload(array $file, string $subfolder = 'items'): ?string {
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    // Max 5MB
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return null;
    }

    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts)) {
        return null;
    }

    $detectedMime = $file['type'] ?? '';
    if (function_exists('finfo_open') && is_file($file['tmp_name'])) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detectedMime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    }

    if (!in_array($detectedMime, $allowedMimes)) {
        return null;
    }

    $uploadDir = dirname(__DIR__) . '/uploads/' . $subfolder;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $filename = uniqid('file_', true) . '.' . $ext;
    $targetPath = $uploadDir . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return 'uploads/' . $subfolder . '/' . $filename;
    }

    return null;
}

// Handle multiple file uploads (e.g., name="photos[]")
function handleMultipleUploads(array $files, string $subfolder = 'items', int $maxFiles = 3): array {
    $paths = [];
    if (empty($files['name']) || !is_array($files['name'])) {
        return $paths;
    }

    $count = min(count($files['name']), $maxFiles);
    for ($i = 0; $i < $count; $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }
        $single = [
            'name' => $files['name'][$i],
            'type' => $files['type'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error' => $files['error'][$i],
            'size' => $files['size'][$i],
        ];
        $saved = handleUpload($single, $subfolder);
        if ($saved) {
            $paths[] = $saved;
        }
    }
    return $paths;
}

// Resolve media URL (supports both external URLs and relative upload paths)
function resolveMediaUrl(?string $path): string {
    if (empty($path)) {
        return 'https://images.unsplash.com/photo-1584438784894-089d6a62b8fa?auto=format&fit=crop&w=800&q=80';
    }
    if (preg_match('#^(https?://|/)#i', $path)) {
        return $path;
    }
    return baseUrl($path);
}

// Delete an item, its claims, and any locally uploaded media files
function deleteItemAndAssets(PDO $pdo, int $itemId): bool {
    if ($itemId <= 0) {
        return false;
    }

    $stmt = $pdo->prepare("SELECT id, primary_image, images FROM items WHERE id = ? LIMIT 1");
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();
    if (!$item) {
        return false;
    }

    $mediaPaths = [];
    if (!empty($item['primary_image'])) {
        $mediaPaths[] = $item['primary_image'];
    }
    if (!empty($item['images'])) {
        $decoded = json_decode($item['images'], true);
        if (is_array($decoded)) {
            $mediaPaths = array_merge($mediaPaths, $decoded);
        }
    }

    $claimStmt = $pdo->prepare("SELECT proof_images FROM claims WHERE item_id = ?");
    $claimStmt->execute([$itemId]);
    foreach ($claimStmt->fetchAll() as $cl) {
        if (!empty($cl['proof_images'])) {
            $decodedProofs = json_decode($cl['proof_images'], true);
            if (is_array($decodedProofs)) {
                $mediaPaths = array_merge($mediaPaths, $decodedProofs);
            }
        }
    }

    $rootDir = dirname(__DIR__);
    foreach (array_unique($mediaPaths) as $urlOrPath) {
        if (!is_string($urlOrPath)) {
            continue;
        }
        $pos = strpos($urlOrPath, 'uploads/');
        if ($pos !== false) {
            $relPath = substr($urlOrPath, $pos);
            if (!str_contains($relPath, '..')) {
                $fullPath = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
        }
    }

    $pdo->prepare("DELETE FROM claims WHERE item_id = ?")->execute([$itemId]);
    $pdo->prepare("DELETE FROM items WHERE id = ?")->execute([$itemId]);
    return true;
}
