<?php
include_once __DIR__ . '/../include/db.php';
startSession();
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/pages/dashboard.php'); exit; }

$error    = '';
$redirect = $_GET['redirect'] ?? (BASE_URL . '/pages/dashboard.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(strtolower($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';

    if (!$email || !$pass) {
        $error = 'Please enter your email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare('SELECT id,first_name,last_name,email,password FROM users WHERE email=?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['flash'][]    = ['type'=>'success','msg'=>'Welcome back, ' . $user['first_name'] . '! 👟'];
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle  = 'Login';
$activePage = 'login';
include __DIR__ . '/../include/header.php';
?>

<div class="form-wrap">
  <h1>Login</h1>
  <p>Welcome back! Sign in to your account.</p>

  <?php if ($error): ?>
    <div class="flash flash-error" style="margin-bottom:20px;padding:12px 16px"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <input type="hidden" name="redirect" value="<?= h($redirect) ?>">
    <div class="form-group">
      <label>Email Address</label>
      <input type="email" name="email" value="<?= h($_POST['email'] ?? '') ?>" placeholder="you@email.com" required autofocus>
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" placeholder="••••••••" required>
    </div>
    <button class="btn btn-full" type="submit">Login to KickOn</button>
  </form>

  <div class="or-divider">or</div>
  <div class="auth-switch">Don't have an account? <a href="<?= BASE_URL ?>/pages/register.php">Register here</a></div>
</div>

<?php include __DIR__ . '/../include/footer.php'; ?>
<script>var BASE_URL='<?= BASE_URL ?>';</script>
