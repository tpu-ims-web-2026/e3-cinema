<?php
// movies.php
require 'config.php';

$search = trim($_GET['q'] ?? '');
$genre  = trim($_GET['genre'] ?? '');

// Dinamik PDO Prepared Statement ile arama ve filtreleme
$sql = 'SELECT m.*, (24 - COUNT(r.id)) AS available_seats
        FROM movies m
        LEFT JOIN reservations r ON m.id = r.movie_id
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND m.title LIKE ?';
    $params[] = '%' . $search . '%';
}

if ($genre !== '') {
    $sql .= ' AND m.genre = ?';
    $params[] = $genre;
}

$sql .= ' GROUP BY m.id ORDER BY m.showtime ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movies = $stmt->fetchAll();

// Filtre kutusu için mevcut türleri çek
$genres_stmt = $pdo->query('SELECT DISTINCT genre FROM movies ORDER BY genre ASC');
$genres = $genres_stmt->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'Filmler ve Seanslar';
require 'includes/header.php';
?>

<h1 style="margin-bottom: 0.4rem;">Filmler &amp; Seanslar</h1>
<p class="movie-meta" style="margin-bottom: 1.5rem;">Film adına veya türüne göre filtreleyerek koltuk seçimine geçebilirsiniz.</p>

<!-- Arama ve Filtreleme Formu -->
<form method="GET" action="movies.php" class="form-card" style="max-width: 100%; margin-bottom: 2rem; padding: 1.2rem;">
    <div class="header-flex">
        <div class="form-group" style="flex: 2; min-width: 200px; margin-bottom: 0;">
            <label for="q">Film Adı Ara</label>
            <input type="text" id="q" name="q" placeholder="Örn: Yıldızlararası..."
                   value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div class="form-group" style="flex: 1; min-width: 160px; margin-bottom: 0;">
            <label for="genre">Tür Filtrele</label>
            <select id="genre" name="genre">
                <option value="">Tüm Türler</option>
                <?php foreach ($genres as $g): ?>
                    <option value="<?php echo htmlspecialchars($g, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php echo $genre === $g ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($g, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="display: flex; gap: 0.5rem; align-self: flex-end;">
            <button type="submit" class="btn-primary">Filtrele</button>
            <?php if ($search !== '' || $genre !== ''): ?>
                <a href="movies.php" class="btn-outline">Sıfırla</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if (empty($movies)): ?>
    <div class="alert alert-error">Aramanızla eşleşen film veya seans bulunamadı.</div>
<?php else: ?>
    <div class="movies-grid">
        <?php foreach ($movies as $movie): ?>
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
                    <p class="movie-meta" style="color: var(--success);">
                        Boş Koltuk: <?php echo max(0, (int)$movie['available_seats']); ?> / 24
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