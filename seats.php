<?php
// seats.php
require 'config.php';

// Rezervasyon için giriş zorunlu
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$movie_id = (int)($_GET['movie_id'] ?? $_POST['movie_id'] ?? 0);
if ($movie_id <= 0) {
    header('Location: movies.php');
    exit;
}

// Film bilgilerini getir
$stmt = $pdo->prepare('SELECT * FROM movies WHERE id = ?');
$stmt->execute([$movie_id]);
$movie = $stmt->fetch();

if (!$movie) {
    header('Location: movies.php');
    exit;
}

// Salon düzeni: 4 sıra (A-D) x 6 koltuk (1-6) = 24 koltuk
$rows = ['A', 'B', 'C', 'D'];
$cols = [1, 2, 3, 4, 5, 6];
$valid_seats = [];
foreach ($rows as $r) {
    foreach ($cols as $c) {
        $valid_seats[] = $r . $c;
    }
}

$errors = [];

// POST: Koltuk Rezervasyon İşlemi (İMZA ÖZELLİK)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_seats = $_POST['seats'] ?? [];
    $customer_note  = trim($_POST['customer_note'] ?? '');

    if (!is_array($selected_seats) || empty($selected_seats)) {
        $errors[] = 'Lütfen en az bir koltuk seçiniz.';
    } else {
        // Sadece geçerli salon koltuk kodlarını kabul et (Manipülasyon engeli)
        $clean_seats = [];
        foreach ($selected_seats as $s) {
            $s = strtoupper(trim((string)$s));
            if (in_array($s, $valid_seats, true)) {
                $clean_seats[] = $s;
            }
        }
        $clean_seats = array_unique($clean_seats);

        if (empty($clean_seats)) {
            $errors[] = 'Geçersiz koltuk seçimi tespit edildi.';
        } else {
            try {
                // Atomik işlem başlat (Ya hepsi alınır ya hiçbiri alınmaz)
                $pdo->beginTransaction();

                $check_stmt  = $pdo->prepare('SELECT id FROM reservations WHERE movie_id = ? AND seat_code = ? FOR UPDATE');
                $insert_stmt = $pdo->prepare('INSERT INTO reservations (user_id, movie_id, seat_code, customer_note) VALUES (?, ?, ?, ?)');

                foreach ($clean_seats as $seat_code) {
                    // 1. Katman: PHP seviyesinde koltuk dolu mu kontrolü
                    $check_stmt->execute([$movie_id, $seat_code]);
                    if ($check_stmt->fetch()) {
                        throw new RuntimeException("Üzgünüz, {$seat_code} numaralı koltuk az önce başka bir kullanıcı tarafından rezerve edildi!");
                    }

                    // 2. Katman: Veritabanı UNIQUE(movie_id, seat_code) kısıtı ile güvenli kayıt
                    $insert_stmt->execute([
                        $_SESSION['user_id'],
                        $movie_id,
                        $seat_code,
                        $customer_note !== '' ? $customer_note : null
                    ]);
                }

                $pdo->commit();
                header('Location: my_tickets.php?booked=1');
                exit;
            } catch (RuntimeException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $e->getMessage();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'Seçtiğiniz koltuklardan biri zaten dolu olduğu için işlem iptal edildi.';
            }
        }
    }
}

// Bu seans için dolu koltukları çek
$occ_stmt = $pdo->prepare('SELECT seat_code FROM reservations WHERE movie_id = ?');
$occ_stmt->execute([$movie_id]);
$occupied_seats = $occ_stmt->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'Koltuk Seçimi - ' . $movie['title'];
require 'includes/header.php';
?>

<h1 style="margin-bottom: 0.3rem;"><?php echo htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
<p class="movie-meta" style="margin-bottom: 1.5rem;">
    <?php echo htmlspecialchars($movie['hall_name'], ENT_QUOTES, 'UTF-8'); ?> •
    <?php echo date('d.m.Y H:i', strtotime($movie['showtime'])); ?> •
    Bilet Birim Fiyatı: <strong><?php echo number_format((float)$movie['price'], 2); ?> TL</strong>
</p>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
            <p><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" action="seats.php?movie_id=<?php echo (int)$movie['id']; ?>" id="seatBookingForm"
      data-ticket-price="<?php echo htmlspecialchars((string)$movie['price'], ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="movie_id" value="<?php echo (int)$movie['id']; ?>">

    <div class="seat-layout">
        <!-- Sol Taraf: Sinema Salonu Koltuk Haritası -->
        <div class="auditorium">
            <div class="screen-bar">PERDE</div>

            <?php foreach ($rows as $row): ?>
                <div class="seat-row">
                    <?php foreach ($cols as $col): ?>
                        <?php
                        $code = $row . $col;
                        $is_occupied = in_array($code, $occupied_seats, true);
                        ?>
                        <?php if ($is_occupied): ?>
                            <span class="seat-box occupied" title="Dolu Koltuk"><?php echo $code; ?></span>
                        <?php else: ?>
                            <label class="seat-item">
                                <input type="checkbox" name="seats[]" value="<?php echo $code; ?>" class="seat-checkbox">
                                <span class="seat-box"><?php echo $code; ?></span>
                            </label>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <div style="display: flex; justify-content: center; gap: 1.5rem; margin-top: 1.5rem; font-size: 0.82rem; color: var(--text-muted);">
                <span>⬜ Boş</span>
                <span style="color: var(--success);">🟩 Seçili</span>
                <span style="color: #fca5a5;">🟥 Dolu</span>
            </div>
        </div>

        <!-- Sağ Taraf: Canlı Seçim Özeti (JS DOM Etkileşimi) -->
        <div class="booking-summary">
            <h2 style="font-size: 1.15rem; margin-bottom: 1rem;">Rezervasyon Özeti</h2>

            <p class="movie-meta" style="margin-bottom: 0.5rem;">
                Seçili Koltuklar: <strong id="selectedSeatsText" style="color: var(--text-main);">Henüz seçilmedi</strong>
            </p>
            <p class="movie-meta" style="margin-bottom: 1.2rem;">
                Toplam Tutar: <strong id="totalPriceText" style="color: var(--success); font-size: 1.1rem;">0.00 TL</strong>
            </p>

            <div class="form-group">
                <label for="customer_note">Bilet Notu (İsteğe Bağlı)</label>
                <input type="text" id="customer_note" name="customer_note" maxlength="255"
                       placeholder="Örn: Öğrenci kimliği ile giriş">
            </div>

            <button type="submit" class="btn-primary" style="width: 100%;">Rezervasyonu Tamamla</button>
        </div>
    </div>
</form>

<script src="seat_picker.js"></script>

<?php require 'includes/footer.php'; ?>