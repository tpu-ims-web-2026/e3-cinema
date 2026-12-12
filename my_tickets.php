<?php
// my_tickets.php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$message = '';

// Bilet İptal İşlemi (Sadece biletin gerçek sahibi silebilir - IDOR Koruması)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $res_id = (int)($_POST['reservation_id'] ?? 0);
    if ($res_id > 0) {
        $del = $pdo->prepare('DELETE FROM reservations WHERE id = ? AND user_id = ?');
        $del->execute([$res_id, $user_id]);
        if ($del->rowCount() > 0) {
            $message = 'Rezervasyonunuz iptal edildi ve koltuk tekrar satışa açıldı.';
        }
    }
}

// Kullanıcının biletlerini film bilgileriyle birleştirerek (JOIN) çek
$stmt = $pdo->prepare(
    'SELECT r.id AS reservation_id, r.seat_code, r.customer_note, r.created_at,
            m.title, m.hall_name, m.showtime, m.price
     FROM reservations r
     INNER JOIN movies m ON r.movie_id = m.id
     WHERE r.user_id = ?
     ORDER BY m.showtime ASC, r.seat_code ASC'
);
$stmt->execute([$user_id]);
$tickets = $stmt->fetchAll();

$page_title = 'Biletlerim';
require 'includes/header.php';
?>

<h1 style="margin-bottom: 0.4rem;">Biletlerim</h1>
<p class="movie-meta" style="margin-bottom: 1.5rem;">Aktif sinema rezervasyonlarınızı görüntüleyebilir veya iptal edebilirsiniz.</p>

<?php if (isset($_GET['booked'])): ?>
    <div class="alert alert-success">
        Tebrikler! Koltuk rezervasyonunuz başarıyla tamamlandı.
    </div>
<?php endif; ?>

<?php if ($message !== ''): ?>
    <div class="alert alert-success">
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<?php if (empty($tickets)): ?>
    <div class="form-card" style="max-width: 100%; text-align: center;">
        <p class="movie-meta" style="margin-bottom: 1rem;">Henüz satın alınmış bir biletiniz bulunmuyor.</p>
        <a href="movies.php" class="btn-primary">Filmleri İncele ve Koltuk Seç</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Film</th>
                    <th>Salon &amp; Seans</th>
                    <th>Koltuk</th>
                    <th>Ücret</th>
                    <th>Bilet Notu</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $t): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($t['title'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td>
                            <?php echo htmlspecialchars($t['hall_name'], ENT_QUOTES, 'UTF-8'); ?><br>
                            <span class="movie-meta"><?php echo date('d.m.Y H:i', strtotime($t['showtime'])); ?></span>
                        </td>
                        <td>
                            <span class="user-badge" style="color: var(--success); font-weight: 700;">
                                <?php echo htmlspecialchars($t['seat_code'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td><?php echo number_format((float)$t['price'], 2); ?> TL</td>
                        <td><?php echo htmlspecialchars($t['customer_note'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <form method="POST" action="my_tickets.php" onsubmit="return confirm('Bu bileti iptal etmek istediğinize emin misiniz?');">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="reservation_id" value="<?php echo (int)$t['reservation_id']; ?>">
                                <button type="submit" class="btn-danger btn-small">İptal Et</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>