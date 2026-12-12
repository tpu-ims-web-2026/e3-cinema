<?php
// index.php
require 'config.php';

// Yaklaşan ilk 3 filmi getir
$stmt = $pdo->query('SELECT * FROM movies ORDER BY showtime ASC LIMIT 3');
$featured_movies = $stmt->fetchAll();

$page_title = 'Ana Sayfa';
require 'includes/header.php';
?>

<section class="hero-box">
    <div>
        <h1 style="font-size: 2rem; margin-bottom: 0.6rem;">Sinema Keyfini Yerinden Seç</h1>
        <p class="movie-meta" style="font-size: 1rem; max-width: 560px; margin-bottom: 1.4rem;">
            NovaScreen Cinema ile vizyondaki filmleri inceleyin, seansınızı seçin ve salon haritasından koltuğunuzu saniyeler içinde rezerve edin.
        </p>
        <div style="display: flex; gap: 0.8rem; flex-wrap: wrap;">
            <a href="movies.php" class="btn-primary">Tüm Filmleri Gör</a>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="register.php" class="btn-outline">Hemen Üye Ol</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<h2 style="margin-bottom: 1.2rem; font-size: 1.35rem;">Vizyondaki Öne Çıkan Seanslar</h2>

<?php if (empty($featured_movies)): ?>
    <div class="alert">Şu anda vizyonda planlanmış seans bulunmuyor.</div>
<?php else: ?>
    <div class="movies-grid">
        <?php foreach ($featured_movies as $movie): ?>
            <article class="movie-card">
                <img src="<?php echo htmlspecialchars($movie['poster_path'], ENT_QUOTES, 'UTF-8'); ?>"
                     alt="<?php echo htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="movie-body">
                    <h3><?php echo htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="movie-meta">
                        <?php echo htmlspecialchars($movie['genre'], ENT_QUOTES, 'UTF-8'); ?> •
                        <?php echo (int)$movie['duration']; ?> dk
                    </p>
                    <p class="movie-meta">
                        <strong><?php echo htmlspecialchars($movie['hall_name'], ENT_QUOTES, 'UTF-8'); ?></strong> —
                        <?php echo date('d.m.Y H:i', strtotime($movie['showtime'])); ?>
                    </p>
                    <div class="movie-footer">
                        <strong><?php echo number_format((float)$movie['price'], 2); ?> TL</strong>
                        <a href="seats.php?movie_id=<?php echo (int)$movie['id']; ?>" class="btn-primary btn-small">Koltuk Seç</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>