<?php
require_once 'config/db.php';

// Lấy tab đang chọn (mặc định: now_showing)
$tab = $_GET['tab'] ?? 'now_showing';
$allowedTabs = ['coming_soon', 'now_showing', 'special'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'now_showing';
}

$city = $_GET['city'] ?? 'TP. Hồ Chí Minh';

// Truy vấn phim theo tab
// Lưu ý: nếu bảng movies của bạn chỉ có ENUM('now_showing','coming_soon'),
// tab 'special' sẽ trả về danh sách rỗng mà không gây lỗi SQL.
if ($tab === 'special') {
    $stmt = $pdo->prepare("SELECT * FROM movies WHERE status = 'special' ORDER BY id DESC LIMIT 12");
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("SELECT * FROM movies WHERE status = ? ORDER BY release_date DESC, id DESC LIMIT 12");
    $stmt->execute([$tab]);
}
$movies = $stmt->fetchAll();

// Danh sách banner slider mẫu
$banners = [
    ['title' => 'SIÊU PHẨM ĐIỆN ẢNH THÁNG NÀY', 'sub' => 'Đặt vé online nhanh chóng - Chọn ghế chuẩn vị trí đẹp'],
    ['title' => 'ƯU ĐÃI THÀNH VIÊN MỖI TUẦN', 'sub' => 'Tích điểm đổi vé miễn phí & combo bắp nước hấp dẫn'],
    ['title' => 'TRẢI NGHIỆM ÂM THANH & HÌNH ẢNH ĐỈNH CAO', 'sub' => 'Phòng chiếu hiện đại - Lịch chiếu cập nhật liên tục'],
    ['title' => 'SUẤT CHIẾU SỚM ĐẶC BIỆT', 'sub' => 'Săn vé sớm cùng hội bạn ngay hôm nay'],
    ['title' => 'QUÀ TẶNG KÈM VÉ GIỚI HẠN', 'sub' => 'Số lượng có hạn tại các cụm rạp']
];
?>
<?php
$pageTitle = 'Trang Chủ - Cinema Booking';
require_once 'config/db.php';

// Lấy tab đang chọn (mặc định: now_showing)
$tab = $_GET['tab'] ?? 'now_showing';
$allowedTabs = ['coming_soon', 'now_showing', 'special'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'now_showing';
}

$city = $_GET['city'] ?? 'TP. Hồ Chí Minh';

if ($tab === 'special') {
    $stmt = $pdo->prepare("SELECT * FROM movies WHERE status = 'special' ORDER BY id DESC LIMIT 12");
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("SELECT * FROM movies WHERE status = ? ORDER BY release_date DESC, id DESC LIMIT 12");
    $stmt->execute([$tab]);
}
$movies = $stmt->fetchAll();

$banners = [
    ['title' => 'SIÊU PHẨM ĐIỆN ẢNH THÁNG NÀY', 'sub' => 'Đặt vé online nhanh chóng - Chọn ghế chuẩn vị trí đẹp'],
    ['title' => 'ƯU ĐÃI THÀNH VIÊN MỖI TUẦN', 'sub' => 'Tích điểm đổi vé miễn phí & combo bắp nước hấp dẫn'],
    ['title' => 'TRẢI NGHIỆM ÂM THANH & HÌNH ẢNH ĐỈNH CAO', 'sub' => 'Phòng chiếu hiện đại - Lịch chiếu cập nhật liên tục'],
    ['title' => 'SUẤT CHIẾU SỚM ĐẶC BIỆT', 'sub' => 'Săn vé sớm cùng hội bạn ngay hôm nay'],
    ['title' => 'QUÀ TẶNG KÈM VÉ GIỚI HẠN', 'sub' => 'Số lượng có hạn tại các cụm rạp']
];

require_once 'includes/header.php';
?>

    <!-- Banner Slider -->
    <section class="hero-slider" aria-label="Banner khuyến mãi">
        <?php foreach ($banners as $idx => $b): ?>
            <div class="hero-slide <?= $idx === 0 ? 'active' : '' ?>">
                <h1><?= htmlspecialchars($b['title']) ?></h1>
                <p><?= htmlspecialchars($b['sub']) ?></p>
            </div>
        <?php endforeach; ?>

        <div class="slider-dots">
            <?php foreach ($banners as $idx => $b): ?>
                <button type="button"
                        class="slider-dot <?= $idx === 0 ? 'active' : '' ?>"
                        data-index="<?= $idx ?>"
                        aria-label="Slide <?= $idx + 1 ?>"></button>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Movie Tabs -->
    <div class="movie-tabs-wrap">
        <a href="index.php?tab=coming_soon&city=<?= urlencode($city) ?>"
           class="movie-tab <?= $tab === 'coming_soon' ? 'active' : '' ?>">
            Phim Sắp Chiếu
        </a>
        <a href="index.php?tab=now_showing&city=<?= urlencode($city) ?>"
           class="movie-tab <?= $tab === 'now_showing' ? 'active' : '' ?>">
            Phim Đang Chiếu
        </a>
        <a href="index.php?tab=special&city=<?= urlencode($city) ?>"
           class="movie-tab <?= $tab === 'special' ? 'active' : '' ?>">
            Suất Chiếu Đặc Biệt
        </a>
    </div>

    <!-- Main Movie Grid + Side Banners -->
    <section class="movies-section">
        <aside class="side-banner" aria-hidden="true"></aside>

        <div class="movie-grid">
            <?php if (empty($movies)): ?>
                <div class="empty-movie">
                    Hiện chưa có phim nào trong danh mục này.
                </div>
            <?php else: ?>
                <?php foreach ($movies as $movie): ?>
                    <?php
                    $hasPoster = !empty($movie['poster']) && file_exists(__DIR__ . '/assets/uploads/' . $movie['poster']);
                    ?>
                    <article class="movie-card">
                        <a href="movie_detail.php?id=<?= (int)$movie['id'] ?>" class="poster-box">
                            <?php if ($hasPoster): ?>
                                <img src="assets/uploads/<?= htmlspecialchars($movie['poster']) ?>"
                                     alt="<?= htmlspecialchars($movie['title']) ?>">
                            <?php endif; ?>
                        </a>

                        <h3 class="movie-title" title="<?= htmlspecialchars($movie['title']) ?>">
                            <?= htmlspecialchars($movie['title']) ?>
                        </h3>
                        <div class="movie-meta" title="<?= htmlspecialchars($movie['genre'] ?? '') ?>">
                            <?= htmlspecialchars($movie['genre'] ?: 'Thể loại') ?>
                        </div>

                        <div class="movie-duration">
                            Thời lượng: <?= (int)$movie['duration'] ?> phút
                        </div>

                        <a href="movie_detail.php?id=<?= (int)$movie['id'] ?>" class="btn-buy">
                            <span>🎟</span>
                            <span>Mua Vé</span>
                        </a>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <aside class="side-banner" aria-hidden="true"></aside>
    </section>

    <!-- Sự Kiện -->
    <section class="events-section" id="events">
        <h2 class="section-heading">Sự Kiện</h2>
        <hr class="section-divider">

        <div class="events-top-grid">
            <a href="#" class="event-box">Sự kiện nổi bật 1</a>
            <a href="#" class="event-box">Sự kiện nổi bật 2</a>
            <a href="#" class="event-box">Sự kiện nổi bật 3</a>
        </div>

        <hr class="section-divider">

        <div class="events-bottom-grid">
            <a href="#" class="promo-box">Ưu đãi thành viên</a>
            <a href="#" class="promo-box">Combo bắp nước</a>
        </div>
    </section>

    <?php require_once 'includes/footer.php'; ?>
<script>
(function () {
    const slides = document.querySelectorAll('.hero-slide');
    const dots = document.querySelectorAll('.slider-dot');
    if (!slides.length) return;

    let current = 0;

    function showSlide(index) {
        slides.forEach((s, i) => s.classList.toggle('active', i === index));
        dots.forEach((d, i) => d.classList.toggle('active', i === index));
        current = index;
    }

    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            showSlide(Number(dot.dataset.index));
        });
    });

    setInterval(() => {
        showSlide((current + 1) % slides.length);
    }, 4500);
})();
</script>


<script>
(function () {
    const slides = document.querySelectorAll('.hero-slide');
    const dots = document.querySelectorAll('.slider-dot');
    if (!slides.length) return;

    let current = 0;

    function showSlide(index) {
        slides.forEach((s, i) => s.classList.toggle('active', i === index));
        dots.forEach((d, i) => d.classList.toggle('active', i === index));
        current = index;
    }

    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            showSlide(Number(dot.dataset.index));
        });
    });

    setInterval(() => {
        showSlide((current + 1) % slides.length);
    }, 4500);
})();
</script>
</body>
</html>