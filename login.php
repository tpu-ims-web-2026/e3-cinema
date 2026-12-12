<?php
// login.php
require 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Lütfen e-posta ve şifre alanlarını doldurun.';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Session Fixation saldırısına karşı oturum kimliğini yenile
            session_regenerate_id(true);

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role']      = $user['role'];

            // Rol admin ise doğrudan admin paneline, değilse filmlere yönlendir
            if ($user['role'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: movies.php');
            }
            exit;
        } else {
            $error = 'E-posta adresi veya şifre hatalı.';
        }
    }
}

$page_title = 'Giriş Yap';
require 'includes/header.php';
?>

<div class="form-card">
    <h1 style="margin-bottom: 0.5rem;">Giriş Yap</h1>
    <p class="movie-meta" style="margin-bottom: 1.5rem;">NovaScreen hesabınıza erişin.</p>

    <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success">
            Kaydınız başarıyla tamamlandı! Şimdi giriş yapabilirsiniz.
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div class="form-group">
            <label for="email">E-posta Adresi</label>
            <input type="email" id="email" name="email" required
                   value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div class="form-group">
            <label for="password">Şifre</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit" class="btn-primary" style="width: 100%;">Giriş Yap</button>
    </form>

    <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--border); font-size: 0.82rem; color: var(--text-muted);">
        <strong>Hızlı Test Hesapları (Şifre: 123456):</strong><br>
        Admin: <code>admin@novascreen.test</code><br>
        Üye: <code>ahmet@novascreen.test</code>
    </div>
</div>

<?php require 'includes/footer.php'; ?>