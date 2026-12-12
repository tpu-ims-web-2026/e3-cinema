<?php
// register.php
require 'config.php';

// Zaten giriş yapmışsa ana sayfaya yönlendir
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // Sunucu Taraflı (PHP) Doğrulama
    if (mb_strlen($name) < 2) {
        $errors[] = 'Ad Soyad en az 2 karakter olmalıdır.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçerli bir e-posta adresi giriniz.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Şifre en az 6 karakter olmalıdır.';
    }
    if ($password !== $password_confirm) {
        $errors[] = 'Girilen şifreler birbiriyle uyuşmuyor.';
    }

    // E-posta veritabanında daha önce kayıtlı mı?
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Bu e-posta adresi ile daha önce kayıt olunmuş.';
        }
    }

    // Kayıt İşlemi
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $insert->execute([$name, $email, $hash, 'user']);

        // Kayıt başarılı, giriş sayfasına mesajla yönlendir
        header('Location: login.php?registered=1');
        exit;
    }
}

$page_title = 'Kayıt Ol';
require 'includes/header.php';
?>

<div class="form-card">
    <h1 style="margin-bottom: 0.5rem;">Hesap Oluştur</h1>
    <p class="movie-meta" style="margin-bottom: 1.5rem;">Bilet almak ve koltuk seçmek için üye olun.</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul style="margin-left: 1.2rem;">
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php" id="registerForm" novalidate>
        <div class="form-group">
            <label for="name">Ad Soyad</label>
            <input type="text" id="name" name="name" required minlength="2"
                   value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div class="form-group">
            <label for="email">E-posta Adresi</label>
            <input type="email" id="email" name="email" required
                   value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div class="form-group">
            <label for="password">Şifre (En az 6 karakter)</label>
            <input type="password" id="password" name="password" required minlength="6">
        </div>

        <div class="form-group">
            <label for="password_confirm">Şifre Tekrar</label>
            <input type="password" id="password_confirm" name="password_confirm" required minlength="6">
        </div>

        <button type="submit" class="btn-primary" style="width: 100%;">Kayıt Ol</button>
    </form>

    <p class="movie-meta" style="margin-top: 1.2rem; text-align: center;">
        Zaten hesabınız var mı? <a href="login.php" style="color: var(--accent);">Giriş Yapın</a>
    </p>
</div>

<script>
// İstemci Taraflı (JS) Form Doğrulama
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const pass = document.getElementById('password').value;
    const passConfirm = document.getElementById('password_confirm').value;
    const name = document.getElementById('name').value.trim();

    if (name.length < 2) {
        alert('Lütfen en az 2 karakterli bir ad soyad girin.');
        e.preventDefault();
        return;
    }
    if (pass.length < 6) {
        alert('Şifreniz en az 6 karakter olmalıdır.');
        e.preventDefault();
        return;
    }
    if (pass !== passConfirm) {
        alert('Şifreler birbiriyle eşleşmiyor!');
        e.preventDefault();
    }
});
</script>

<?php require 'includes/footer.php'; ?>