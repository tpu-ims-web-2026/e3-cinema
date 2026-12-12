<?php
// admin.php
require 'config.php';

// 1. Sunucu Taraflı Yetki Kontrolü (Sadece Admin girebilir)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';
$edit_movie = null;

// Uploads klasörü yoksa otomatik oluştur
if (!is_dir('uploads')) {
    mkdir('uploads', 0755, true);
}

// Afiş Yükleme Yardımcı Fonksiyonu (Max 1 MB ve sadece JPG/PNG/WEBP)
function handlePosterUpload(array $file, array &$errors): ?string {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // Yeni dosya seçilmedi
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Dosya yüklenirken bir sunucu hatası oluştu.';
        return null;
    }

    // Boyut kontrolü: En fazla 1 MB (1024 * 1024 bytes)
    if ($file['size'] > 1048576) {
        $errors[] = 'Afiş dosyası en fazla 1 MB boyutunda olabilir.';
        return null;
    }

    // Gerçek dosya içeriğinden MIME türü kontrolü (Güvenlik için uzantıya değil içeriğe bakar)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed_types = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowed_types[$mime])) {
        $errors[] = 'Sadece JPG, PNG veya WEBP formatında görsel yükleyebilirsiniz.';
        return null;
    }

    // Güvenli, küçük harfli ve çakışmayan dosya adı üret
    $new_filename = 'poster_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed_types[$mime];
    $destination = 'uploads/' . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $destination;
    }

    $errors[] = 'Dosya uploads klasörüne taşınamadı.';
    return null;
}

// 2. POST İşlemleri (Ekleme, Güncelleme, Silme)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // SİLME (DELETE)
    if ($action === 'delete') {
        $delete_id = (int)($_POST['movie_id'] ?? 0);
        if ($delete_id > 0) {
            // Varsayılan poster değilse eski görseli diskten temizle
            $stmt = $pdo->prepare('SELECT poster_path FROM movies WHERE id = ?');
            $stmt->execute([$delete_id]);
            $old = $stmt->fetch();

            if ($old && $old['poster_path'] !== 'uploads/default_poster.jpg' && file_exists($old['poster_path'])) {
                unlink($old['poster_path']);
            }

            $del = $pdo->prepare('DELETE FROM movies WHERE id = ?');
            $del->execute([$delete_id]);
            $success = 'Film ve bağlı rezervasyonlar başarıyla silindi.';
        }
    }

    // EKLEME (CREATE) VEYA GÜNCELLEME (UPDATE)
    if ($action === 'create' || $action === 'update') {
        $movie_id  = (int)($_POST['movie_id'] ?? 0);
        $title     = trim($_POST['title'] ?? '');
        $genre     = trim($_POST['genre'] ?? '');
        $duration  = (int)($_POST['duration'] ?? 0);
        $showtime  = trim($_POST['showtime'] ?? '');
        $hall_name = trim($_POST['hall_name'] ?? '');
        $price     = (float)($_POST['price'] ?? 0);

        // Sunucu taraflı alan doğrulama
        if ($title === '') {
            $errors[] = 'Film adı boş bırakılamaz.';
        }
        if ($genre === '') {
            $errors[] = 'Film türü seçilmelidir.';
        }
        if ($duration < 30 || $duration > 300) {
            $errors[] = 'Süre 30 ile 300 dakika arasında olmalıdır.';
        }
        if ($showtime === '') {
            $errors[] = 'Seans tarih ve saati girilmelidir.';
        }
        if ($hall_name === '') {
            $errors[] = 'Salon adı boş bırakılamaz.';
        }
        if ($price <= 0) {
            $errors[] = 'Bilet ücreti 0 TL\'den büyük olmalıdır.';
        }

        // Dosya yükleme kontrolü
        $uploaded_path = null;
        if (isset($_FILES['poster'])) {
            $uploaded_path = handlePosterUpload($_FILES['poster'], $errors);
        }

        if (empty($errors)) {
            // HTML datetime-local formatını (2026-12-25T19:30) MySQL formatına çevir
            $mysql_showtime = date('Y-m-d H:i:s', strtotime($showtime));

            if ($action === 'create') {
                $poster_to_save = $uploaded_path ?? 'uploads/default_poster.jpg';
                $stmt = $pdo->prepare(
                    'INSERT INTO movies (title, genre, duration, poster_path, showtime, hall_name, price)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$title, $genre, $duration, $poster_to_save, $mysql_showtime, $hall_name, $price]);
                $success = 'Yeni film ve seans başarıyla eklendi.';
            } elseif ($action === 'update' && $movie_id > 0) {
                if ($uploaded_path !== null) {
                    $stmt = $pdo->prepare(
                        'UPDATE movies
                         SET title = ?, genre = ?, duration = ?, poster_path = ?, showtime = ?, hall_name = ?, price = ?
                         WHERE id = ?'
                    );
                    $stmt->execute([$title, $genre, $duration, $uploaded_path, $mysql_showtime, $hall_name, $price, $movie_id]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE movies
                         SET title = ?, genre = ?, duration = ?, showtime = ?, hall_name = ?, price = ?
                         WHERE id = ?'
                    );
                    $stmt->execute([$title, $genre, $duration, $mysql_showtime, $hall_name, $price, $movie_id]);
                }
                $success = 'Film bilgileri güncellendi.';
            }
        }
    }
}

// 3. Düzenlenecek Film Seçildiyse (GET ?edit=ID)
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT * FROM movies WHERE id = ?');
    $stmt->execute([$edit_id]);
    $edit_movie = $stmt->fetch();
}

// 4. Tüm Filmleri ve Doluluk Sayılarını Listele (READ)
$movies_stmt = $pdo->query(
    'SELECT m.*, COUNT(r.id) AS booked_count
     FROM movies m
     LEFT JOIN reservations r ON m.id = r.movie_id
     GROUP BY m.id
     ORDER BY m.showtime ASC'
);
$movies = $movies_stmt->fetchAll();

$page_title = 'Admin Paneli';
require 'includes/header.php';
?>

<h1 style="margin-bottom: 0.4rem;">Admin Paneli — Film &amp; Seans Yönetimi</h1>
<p class="movie-meta" style="margin-bottom: 1.5rem;">Yeni film ekleyebilir, afiş yükleyebilir (maks. 1 MB), mevcut seansları güncelleyebilir veya silebilirsiniz.</p>

<?php if ($success !== ''): ?>
    <div class="alert alert-success">
        <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul style="margin-left: 1.2rem;">
            <?php foreach ($errors as $err): ?>
                <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Film Ekleme / Düzenleme Formu -->
<div class="form-card" style="max-width: 100%; margin-bottom: 2.5rem;">
    <h2 style="margin-bottom: 1rem; font-size: 1.2rem;">
        <?php echo $edit_movie ? 'Filmi Düzenle (#' . (int)$edit_movie['id'] . ')' : 'Yeni Film & Seans Ekle'; ?>
    </h2>

    <form method="POST" action="admin.php" enctype="multipart/form-data" id="adminMovieForm">
        <input type="hidden" name="action" value="<?php echo $edit_movie ? 'update' : 'create'; ?>">
        <?php if ($edit_movie): ?>
            <input type="hidden" name="movie_id" value="<?php echo (int)$edit_movie['id']; ?>">
        <?php endif; ?>

        <div class="header-flex" style="align-items: flex-start;">
            <div class="form-group" style="flex: 2; min-width: 220px;">
                <label for="title">Film Adı</label>
                <input type="text" id="title" name="title" required
                       value="<?php echo htmlspecialchars($edit_movie['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="form-group" style="flex: 1; min-width: 160px;">
                <label for="genre">Tür</label>
                <?php $selected_genre = $edit_movie['genre'] ?? ''; ?>
                <select id="genre" name="genre" required>
                    <option value="">Seçiniz...</option>
                    <?php foreach (['Bilim Kurgu', 'Gerilim', 'Komedi', 'Aksiyon', 'Dram', 'Animasyon'] as $g): ?>
                        <option value="<?php echo $g; ?>" <?php echo $selected_genre === $g ? 'selected' : ''; ?>>
                            <?php echo $g; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="flex: 1; min-width: 130px;">
                <label for="duration">Süre (Dakika)</label>
                <input type="number" id="duration" name="duration" min="30" max="300" required
                       value="<?php echo htmlspecialchars((string)($edit_movie['duration'] ?? '120'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>

        <div class="header-flex" style="align-items: flex-start;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="showtime">Seans Tarih ve Saati</label>
                <?php
                $dt_val = $edit_movie ? date('Y-m-d\TH:i', strtotime($edit_movie['showtime'])) : '';
                ?>
                <input type="datetime-local" id="showtime" name="showtime" required
                       value="<?php echo htmlspecialchars($dt_val, ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="form-group" style="flex: 1; min-width: 160px;">
                <label for="hall_name">Salon Adı</label>
                <input type="text" id="hall_name" name="hall_name" placeholder="Örn: Salon 1" required
                       value="<?php echo htmlspecialchars($edit_movie['hall_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="form-group" style="flex: 1; min-width: 130px;">
                <label for="price">Bilet Fiyatı (TL)</label>
                <input type="number" id="price" name="price" step="0.01" min="1" required
                       value="<?php echo htmlspecialchars((string)($edit_movie['price'] ?? '150.00'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="form-group" style="flex: 1.5; min-width: 220px;">
                <label for="poster">Film Afişi (JPG/PNG/WEBP - Maks. 1 MB)</label>
                <input type="file" id="poster" name="poster" accept=".jpg,.jpeg,.png,.webp">
            </div>
        </div>

        <div style="display: flex; gap: 0.75rem; margin-top: 0.5rem;">
            <button type="submit" class="btn-primary">
                <?php echo $edit_movie ? 'Değişiklikleri Kaydet' : 'Filmi Kaydet'; ?>
            </button>
            <?php if ($edit_movie): ?>
                <a href="admin.php" class="btn-outline">İptal Et</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Mevcut Filmler Tablosu (READ & DELETE) -->
<h2 style="margin-bottom: 1rem; font-size: 1.25rem;">Yayındaki Filmler ve Seanslar</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Afiş</th>
                <th>Film Adı</th>
                <th>Tür / Süre</th>
                <th>Salon &amp; Seans</th>
                <th>Fiyat</th>
                <th>Satılan Koltuk</th>
                <th>İşlemler</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($movies as $m): ?>
                <tr>
                    <td>
                        <img src="<?php echo htmlspecialchars($m['poster_path'], ENT_QUOTES, 'UTF-8'); ?>"
                             alt="Afiş" style="width: 45px; height: 60px; object-fit: cover; border-radius: 4px;">
                    </td>
                    <td><strong><?php echo htmlspecialchars($m['title'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                    <td>
                        <?php echo htmlspecialchars($m['genre'], ENT_QUOTES, 'UTF-8'); ?><br>
                        <span class="movie-meta"><?php echo (int)$m['duration']; ?> dk</span>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($m['hall_name'], ENT_QUOTES, 'UTF-8'); ?><br>
                        <span class="movie-meta"><?php echo date('d.m.Y H:i', strtotime($m['showtime'])); ?></span>
                    </td>
                    <td><?php echo number_format((float)$m['price'], 2); ?> TL</td>
                    <td><?php echo (int)$m['booked_count']; ?> / 24</td>
                    <td>
                        <div style="display: flex; gap: 0.4rem;">
                            <a href="admin.php?edit=<?php echo (int)$m['id']; ?>" class="btn-outline btn-small">Düzenle</a>
                            <form method="POST" action="admin.php" onsubmit="return confirm('Bu filmi ve tüm biletlerini silmek istediğinize emin misiniz?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="movie_id" value="<?php echo (int)$m['id']; ?>">
                                <button type="submit" class="btn-danger btn-small">Sil</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
// İstemci tarafında 1 MB dosya boyutu ön kontrolü
document.getElementById('poster').addEventListener('change', function() {
    if (this.files[0] && this.files[0].size > 1048576) {
        alert('Seçtiğiniz dosya 1 MB sınırını aşıyor! Lütfen daha küçük bir görsel seçin.');
        this.value = '';
    }
});
</script>

<?php require 'includes/footer.php'; ?>