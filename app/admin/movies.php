<?php
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$msg = '';

// Xử lý xóa phim
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $stmtDel = $pdo->prepare("DELETE FROM movies WHERE id = ?");
    $stmtDel->execute([$delId]);
    header('Location: movies.php?deleted=1');
    exit;
}

// Xử lý thêm phim mới
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $duration = (int)($_POST['duration'] ?? 0);
    $release_date = $_POST['release_date'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'now_showing';
    $description = trim($_POST['description'] ?? '');
    $posterName = '';

    if (!empty($_FILES['poster']['name']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed, true)) {
            $posterName = uniqid('movie_', true) . '.' . $ext;
            $targetDir = __DIR__ . '/../assets/uploads/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            move_uploaded_file($_FILES['poster']['tmp_name'], $targetDir . $posterName);
        }
    }

    if ($title !== '' && $duration > 0) {
        $stmtAdd = $pdo->prepare("
            INSERT INTO movies (title, description, duration, genre, release_date, poster, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmtAdd->execute([$title, $description, $duration, $genre, $release_date, $posterName, $status]);
        $msg = 'Đã thêm phim mới!';
    }
}

$movies = $pdo->query("SELECT * FROM movies ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin - Quản lý Phim</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-wrap { max-width: 960px; margin: 32px auto; background: #1f2937; padding: 24px; border-radius: 12px; }
        .nav-admin { display: flex; gap: 16px; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #374151; }
        .nav-admin a { color: #93c5fd; text-decoration: none; font-weight: bold; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .form-group { margin-bottom: 12px; }
        label { display: block; margin-bottom: 4px; font-size: 13px; color: #d1d5db; }
        input, select, textarea { width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #4b5563; background: #ffffff; color: #000000; }
        .btn-add { padding: 10px 18px; background: #16a34a; color: #fff; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; font-size: 14px; }
        th, td { padding: 10px; border-bottom: 1px solid #374151; text-align: left; }
        .del-link { color: #f87171; text-decoration: none; }
        .body-text{color: #fff}
    </style>
</head>
<body class="body-text">    
<div class="admin-wrap">
    <div class="nav-admin">
        <a href="dashboard.php">Tổng quan</a>
        <a href="movies.php">Quản lý Phim</a>
        <a href="showtimes.php">Quản lý Suất chiếu</a>
        <a href="bookings.php">Quản lý vé</a>
        <a href="../index.php">Xem trang khách</a>
    </div>

    <h2>Quản lý Phim</h2>
    <?php if ($msg): ?><p style="color:#4ade80;"><?= htmlspecialchars($msg) ?></p><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="grid-2">
            <div class="form-group">
                <label>Tên phim</label>
                <input type="text" name="title" required>
            </div>
            <div class="form-group">
                <label>Thể loại</label>
                <input type="text" name="genre" placeholder="Hành động, Tâm lý...">
            </div>
            <div class="form-group">
                <label>Thời lượng (phút)</label>
                <input type="number" name="duration" min="1" required>
            </div>
            <div class="form-group">
                <label>Ngày khởi chiếu</label>
                <input type="date" name="release_date" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
                <label>Trạng thái</label>
                <select name="status">
                    <option value="now_showing">Đang chiếu</option>
                    <option value="coming_soon">Sắp chiếu</option>
                </select>
            </div>
            <div class="form-group">
                <label>Poster phim (JPG, PNG, WEBP)</label>
                <input type="file" name="poster" accept="image/*">
            </div>
        </div>
        <div class="form-group">
            <label>Mô tả</label>
            <textarea name="description" rows="3"></textarea>
        </div>
        <button type="submit" class="btn-add">+ Thêm phim</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Tên phim</th>
                <th>Thể loại</th>
                <th>Thời lượng</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($movies as $m): ?>
                <tr>
                    <td><?= (int)$m['id'] ?></td>
                    <td><?= htmlspecialchars($m['title']) ?></td>
                    <td><?= htmlspecialchars($m['genre']) ?></td>
                    <td><?= (int)$m['duration'] ?> phút</td>
                    <td><?= htmlspecialchars($m['status']) ?></td>
                    <td><a href="movies.php?delete=<?= (int)$m['id'] ?>" class="del-link" onclick="return confirm('Xóa phim này?')">Xóa</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
