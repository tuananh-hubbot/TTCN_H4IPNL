<?php
$pageTitle = 'Trang Chủ - Cinema Booking';
require_once __DIR__ . '/config/db.php';

// Lấy tab đang chọn (mặc định: now_showing)
$tab = $_GET['tab'] ?? 'now_showing';
$allowedTabs = ['coming_soon', 'now_showing', 'special'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'now_showing';
}

$city = $_GET['city'] ?? 'TP. Hồ Chí Minh';

// Truy vấn phim theo tab
if ($tab === 'special') {
    $stmt = $pdo->prepare("SELECT * FROM movies WHERE status = 'special' ORDER BY id DESC LIMIT 12");
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("SELECT * FROM movies WHERE status = ? ORDER BY release_date DESC, id DESC LIMIT 12");
    $stmt->execute([$tab]);
}
$movies = $stmt->fetchAll();


require_once __DIR__ . '/includes/header.php';
?>

<!-- Banner Slider -->
<section class="hero-slider" aria-label="Banner khuyến mãi">
    <div class="hero-slide active">
        <img src="data/banners/banner1.png?v=1" alt="Banner 1">
    </div>
    <div class="hero-slide">
        <img src="data/banners/banner2.png?v=1" alt="Banner 2">
    </div>
    <div class="hero-slide">
        <img src="data/banners/banner3.png?v=1" alt="Banner 3">
    </div>
    <div class="hero-slide">
        <img src="data/banners/banner4.png?v=1" alt="Banner 4">
    </div>
    <div class="hero-slide">
        <img src="data/banners/banner5.png?v=1" alt="Banner 5">
    </div>

    <div class="slider-dots">
        <button type="button" class="slider-dot active" data-index="0" aria-label="Slide 1"></button>
        <button type="button" class="slider-dot" data-index="1" aria-label="Slide 2"></button>
        <button type="button" class="slider-dot" data-index="2" aria-label="Slide 3"></button>
        <button type="button" class="slider-dot" data-index="3" aria-label="Slide 4"></button>
        <button type="button" class="slider-dot" data-index="4" aria-label="Slide 5"></button>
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
    <aside class="side-banner">
        <a href="showtimes.php">
            <img src="data/banners/side-left.png?v=1" alt="Banner trái">
        </a>
    </aside>

    <div class="movie-grid">
        <?php if (empty($movies)): ?>
            <div class="empty-movie">
                Hiện chưa có phim nào trong danh mục này.
            </div>
        <?php else: ?>
            <?php foreach ($movies as $movie): ?>
                <?php
                $posterFile = trim((string)($movie['poster'] ?? ''));
                $posterSafe = basename($posterFile);
                $posterFullPath = __DIR__ . '/assets/uploads/' . $posterSafe;
                $hasPoster = ($posterSafe !== '' && file_exists($posterFullPath) && is_file($posterFullPath));
                ?>
                <article class="movie-card">
                    <a href="movie_detail.php?id=<?= (int)$movie['id'] ?>" class="poster-box">
                        <?php if ($hasPoster): ?>
                            <img src="assets/uploads/<?= rawurlencode($posterSafe) ?>"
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

    <aside class="side-banner">
        <a href="showtimes.php">
            <img src="data/banners/side-right.png?v=1" alt="Banner phải">
        </a>
    </aside>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
