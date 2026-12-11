<?php
$pageTitle = 'Lịch Chiếu - Cinema Booking';
require_once __DIR__ . '/config/db.php';

$keyword = trim($_GET['q'] ?? '');

// Lấy danh sách phim (có lọc theo từ khóa tên phim hoặc thể loại nếu người dùng tìm kiếm)
if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $stmtMovies = $pdo->prepare("
        SELECT *
        FROM movies
        WHERE title LIKE ? OR genre LIKE ?
        ORDER BY release_date DESC, id DESC
    ");
    $stmtMovies->execute([$like, $like]);
} else {
    $stmtMovies = $pdo->query("
        SELECT *
        FROM movies
        ORDER BY release_date DESC, id DESC
    ");
}
$movies = $stmtMovies->fetchAll();

// Lấy toàn bộ suất chiếu và gom theo movie_id
$stmtShowtimes = $pdo->query("
    SELECT s.id, s.movie_id, s.show_date, s.start_time, s.base_price, r.name AS room_name
    FROM showtimes s
    JOIN rooms r ON s.room_id = r.id
    ORDER BY s.show_date ASC, s.start_time ASC
");
$allShowtimes = $stmtShowtimes->fetchAll();

$showtimesByMovie = [];
foreach ($allShowtimes as $st) {
    $showtimesByMovie[(int)$st['movie_id']][] = $st;
}

require_once __DIR__ . '/includes/header.php';
?>

<main class="schedule-page-wrap">

    <!-- Thanh tìm kiếm -->
    <form method="GET" action="showtimes.php" class="schedule-search-bar">
        <input type="text"
               name="q"
               class="schedule-search-input"
               placeholder="Tìm kiếm"
               value="<?= htmlspecialchars($keyword) ?>"
               aria-label="Tìm kiếm phim theo tên hoặc thể loại">
        <?php if ($keyword !== ''): ?>
            <a href="showtimes.php" style="font-size:12px;color:#374151;font-weight:700;padding:0 6px;">Xóa</a>
        <?php endif; ?>
        <button type="submit" class="schedule-search-btn">Tìm</button>
    </form>

    <!-- Danh sách phim -->
    <div class="schedule-movie-list">
        <?php if (empty($movies)): ?>
            <div class="schedule-empty">
                Không tìm thấy phim nào khớp với từ khóa "<strong><?= htmlspecialchars($keyword) ?></strong>".
            </div>
        <?php else: ?>
            <?php foreach ($movies as $movie): ?>
                <?php
                $mId = (int)$movie['id'];
                $hasPoster = !empty($movie['poster']) && file_exists(__DIR__ . '/assets/uploads/' . $movie['poster']);
                $movieSlots = $showtimesByMovie[$mId] ?? [];

                // Lấy ngày chiếu gần nhất (nếu có suất chiếu) để hiển thị định dạng dd/mm như wireframe
                $firstDateText = '';
                if (!empty($movieSlots)) {
                    $firstDateText = date('d/m', strtotime($movieSlots[0]['show_date']));
                } elseif (!empty($movie['release_date'])) {
                    $firstDateText = date('d/m', strtotime($movie['release_date']));
                }

                $formatLabel = $movie['format'] ?? '2D Phụ đề';
                ?>
                <article class="schedule-movie-row">
                    <a href="movie_detail.php?id=<?= $mId ?>" class="schedule-poster">
                        <?php if ($hasPoster): ?>
                            <img src="assets/uploads/<?= htmlspecialchars($movie['poster']) ?>"
                                 alt="<?= htmlspecialchars($movie['title']) ?>">
                        <?php endif; ?>
                    </a>

                    <div class="schedule-movie-info">
                        <h2 class="schedule-movie-title">
                            <a href="movie_detail.php?id=<?= $mId ?>">
                                <?= htmlspecialchars($movie['title']) ?>
                            </a>
                        </h2>

                        <div class="schedule-submeta">
                            <span><?= htmlspecialchars($movie['genre'] ?: 'Thể loại') ?></span>
                            <span><?= (int)$movie['duration'] ?> phút</span>
                        </div>

                        <div class="schedule-format"><?= htmlspecialchars($formatLabel) ?></div>

                        <?php if (!empty($movieSlots)): ?>
                            <div class="schedule-times-grid">
                                <?php foreach ($movieSlots as $slot): ?>
                                    <?php
                                    $hm = substr($slot['start_time'], 0, 5);
                                    $titleAttr = $slot['show_date'] . ' - ' . $slot['room_name'] . ' (' . number_format($slot['base_price'], 0, ',', '.') . 'đ)';
                                    ?>
                                    <a href="booking.php?showtime_id=<?= (int)$slot['id'] ?>"
                                       class="schedule-time-btn"
                                       title="<?= htmlspecialchars($titleAttr) ?>">
                                        <?= htmlspecialchars($hm) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="font-size:12px;color:#6b7280;margin:0 0 14px;">Chưa có suất chiếu.</p>
                        <?php endif; ?>

                        <?php if ($firstDateText !== ''): ?>
                            <div class="schedule-date-label"><?= htmlspecialchars($firstDateText) ?></div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
