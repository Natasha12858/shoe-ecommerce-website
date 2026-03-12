<?php
require_once __DIR__ . '/../include/db.php';
startSession();
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/pages/dashboard.php'); exit; }

$error = '';
$data  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name'  => trim($_POST['last_name']  ?? ''),
        'email'      => trim(strtolower($_POST['email']   ?? '')),
        'mobile'     => trim($_POST['mobile']   ?? ''),
        'password'   => $_POST['password']   ?? '',
        'password2'  => $_POST['password2']  ?? '',
        'terms'      => !empty($_POST['terms']),
    ];

    if (!$data['first_name'] || !$data['last_name'] || !$data['email'] || !$data['password'])
        $error = 'All fields are required.';
    elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL))
        $error = 'Invalid email address.';
    elseif (strlen($data['password']) < 8)
        $error = 'Password must be at least 8 characters.';
    elseif ($data['password'] !== $data['password2'])
        $error = 'Passwords do not match.';
    elseif (!$data['terms'])
        $error = 'You must accept the Terms of Service.';
    else {
        $db    = getDB();
        $check = $db->prepare('SELECT id FROM users WHERE email=?');
        $check->bind_param('s', $data['email']);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($data['password'], PASSWORD_BCRYPT);
            $stmt = $db->prepare('INSERT INTO users (first_name,last_name,email,mobile,password) VALUES (?,?,?,?,?)');
            $stmt->bind_param('sssss', $data['first_name'], $data['last_name'], $data['email'], $data['mobile'], $hash);
            $stmt->execute();
            $_SESSION['user_id']   = $db->insert_id;
            $_SESSION['user_name'] = $data['first_name'] . ' ' . $data['last_name'];
            $_SESSION['flash'][]   = ['type'=>'success','msg'=>'Account created! Welcome, ' . $data['first_name'] . '! 🎉'];
            header('Location: ' . BASE_URL . '/pages/dashboard.php');
            exit;
        }
    }
}

$pageTitle  = 'Register';
$activePage = 'register';
include __DIR__ . '/../include/header.php';
?>

<div class="form-wrap" style="max-width:520px">
  <h1>Create Account</h1>
  <p>Join KickOn and enjoy exclusive deals, order history, and faster checkout.</p>

  <?php if ($error): ?>
    <div class="flash flash-error" style="margin-bottom:20px;padding:12px 16px"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="form-row">
      <div class="form-group">
        <label>First Name</label>
        <input type="text" name="first_name" value="<?= h($data['first_name'] ?? '') ?>" placeholder="Ravi" required>
      </div>
      <div class="form-group">
        <label>Last Name</label>
        <input type="text" name="last_name" value="<?= h($data['last_name'] ?? '') ?>" placeholder="Kumar" required>
      </div>
    </div>
    <div class="form-group">
      <label>Email Address</label>
      <input type="email" name="email" value="<?= h($data['email'] ?? '') ?>" placeholder="ravi@email.com" required>
    </div>
    <div class="form-group">
      <label>Mobile Number</label>
      <input type="text" name="mobile" value="<?= h($data['mobile'] ?? '') ?>" placeholder="+91 98765 43210">
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" placeholder="Min. 8 characters" required>
    </div>
    <div class="form-group">
      <label>Confirm Password</label>
      <input type="password" name="password2" placeholder="Re-enter password" required>
    </div>
    <div class="form-group" style="display:flex;align-items:flex-start;gap:12px;margin-top:4px">
      <input type="checkbox" name="terms" id="terms" style="width:auto;margin-top:4px;accent-color:var(--accent)" <?= !empty($data['terms'])?'checked':'' ?>>
      <label for="terms" style="font-size:0.85rem;color:var(--muted);letter-spacing:0;text-transform:none;cursor:pointer">
        I agree to KickOn's <span style="color:var(--accent)">Terms of Service</span> and <span style="color:var(--accent)">Privacy Policy</span>
      </label>
    </div>
    <button class="btn btn-full" type="submit" style="margin-top:8px">Create My Account</button>
  </form>

  <div class="or-divider">or</div>
  <div class="auth-switch">Already have an account? <a href="<?= BASE_URL ?>/pages/login.php">Login here</a></div>
</div>

<?php include __DIR__ . '/../include/footer.php'; ?>
<script>var BASE_URL='<?= BASE_URL ?>';</script>
