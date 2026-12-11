<?php
require_once __DIR__ . '/config/db.php';

$movie_id = isset($_GET['id']) ? (int)$_GET['id'] : 1;

$stmt = $pdo->prepare("SELECT * FROM movies WHERE id = ? LIMIT 1");
$stmt->execute([$movie_id]);
$movie = $stmt->fetch();

if (!$movie) {
    $pageTitle = 'Không tìm thấy phim - Cinema Booking';
    require_once __DIR__ . '/includes/header.php';
    echo '<main class="movie-detail-wrap"><p>Không tìm thấy phim.</p><p><a href="index.php" style="color:var(--navy);font-weight:bold;">← Quay lại trang chủ</a></p></main>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $movie['title'] . ' - Thông Tin Phim';

$stmtShow = $pdo->prepare("
    SELECT s.id, s.show_date, s.start_time, s.base_price, r.name AS room_name
    FROM showtimes s
    JOIN rooms r ON s.room_id = r.id
    WHERE s.movie_id = ?
    ORDER BY s.show_date ASC, s.start_time ASC
");
$stmtShow->execute([$movie_id]);
$showtimes = $stmtShow->fetchAll();

// Map ISO day-of-week (1 = Thứ 2 .. 7 = Chủ Nhật)
$daysOfWeek = [
    1 => 'Thứ 2',
    2 => 'Thứ 3',
    3 => 'Thứ 4',
    4 => 'Thứ 5',
    5 => 'Thứ 6',
    6 => 'Thứ 7',
    7 => 'Chủ Nhật',
];

$scheduleByWeekday = [
    1 => [],
    2 => [],
    3 => [],
    4 => [],
    5 => [],
    6 => [],
    7 => [],
];

foreach ($showtimes as $st) {
    $ts = strtotime($st['show_date']);
    if ($ts !== false) {
        $weekdayNum = (int)date('N', $ts);
        $scheduleByWeekday[$weekdayNum][] = $st;
    }
}

$hasPoster = !empty($movie['poster']) && file_exists(__DIR__ . '/assets/uploads/' . $movie['poster']);

require_once __DIR__ . '/includes/header.php';
?>

<main class="movie-detail-wrap">
    <section class="movie-hero">
        <div class="movie-detail-poster">
            <?php if ($hasPoster): ?>
                <img src="assets/uploads/<?= htmlspecialchars($movie['poster']) ?>"
                     alt="<?= htmlspecialchars($movie['title']) ?>">
            <?php endif; ?>
        </div>

        <div class="movie-detail-info">
            <h1 class="movie-detail-title"><?= htmlspecialchars($movie['title']) ?></h1>

            <p class="movie-detail-desc">
                <?= nl2br(htmlspecialchars($movie['description'] ?: 'Chưa có mô tả cho phim này.')) ?>
            </p>

            <dl class="movie-specs">
                <dt>Đạo diễn:</dt>
                <dd><?= htmlspecialchars($movie['director'] ?? 'Đang cập nhật') ?></dd>

                <dt>Diễn viên:</dt>
                <dd><?= htmlspecialchars($movie['cast'] ?? 'Đang cập nhật') ?></dd>

                <dt>Thể loại:</dt>
                <dd><?= htmlspecialchars($movie['genre'] ?: 'Đang cập nhật') ?></dd>

                <dt>Thời lượng:</dt>
                <dd><?= (int)$movie['duration'] ?> phút</dd>

                <dt>Ngôn ngữ:</dt>
                <dd><?= htmlspecialchars($movie['language'] ?? 'Tiếng Việt') ?></dd>

                <dt>Ngày khởi chiếu:</dt>
                <dd><?= !empty($movie['release_date']) ? htmlspecialchars(date('d/m/Y', strtotime($movie['release_date']))) : 'Đang cập nhật' ?></dd>
            </dl>
        </div>
    </section>

    <section class="week-schedule" aria-label="Lịch chiếu trong tuần">
        <div class="week-headers">
            <?php foreach ($daysOfWeek as $num => $label): ?>
                <div class="week-day-title" data-day="<?= $num ?>"><?= htmlspecialchars($label) ?></div>
            <?php endforeach; ?>
        </div>

        <div class="week-slots-grid">
            <?php foreach ($daysOfWeek as $num => $label): ?>
                <div class="day-col" data-day-col="<?= $num ?>">
                    <?php foreach ($scheduleByWeekday[$num] as $slot): ?>
                        <?php
                        $timeShort = substr($slot['start_time'], 0, 5);
                        $tip = $slot['show_date'] . ' - ' . $slot['room_name'] . ' (' . number_format($slot['base_price'], 0, ',', '.') . 'đ)';
                        ?>
                        <a href="booking.php?showtime_id=<?= (int)$slot['id'] ?>"
                           class="time-slot-btn"
                           title="<?= htmlspecialchars($tip) ?>">
                            <?= htmlspecialchars($timeShort) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<script>
(function () {
    const dayTitles = document.querySelectorAll('.week-day-title');
    dayTitles.forEach((el) => {
        el.addEventListener('click', () => {
            dayTitles.forEach((t) => t.classList.remove('active'));
            el.classList.add('active');
        });
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
