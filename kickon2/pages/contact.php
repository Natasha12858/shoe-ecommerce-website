<?php
include_once __DIR__ . '/../include/db.php';
$pageTitle  = 'Contact';
$activePage = 'contact';
$user       = currentUser();

$success = false;
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']    ?? '');
    $email   = trim($_POST['email']   ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $msg     = trim($_POST['message'] ?? '');
    if (!$name || !$email || !$msg)                        $error = 'Please fill all required fields.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))    $error = 'Invalid email address.';
    else {
        $db   = getDB();
        $stmt = $db->prepare('INSERT INTO contact_messages (name,email,subject,message) VALUES (?,?,?,?)');
        $stmt->bind_param('ssss', $name, $email, $subject, $msg);
        if ($stmt->execute()) $success = true;
        else $error = 'Failed to send message. Please try again.';
    }
}

include __DIR__ . '/../include/header.php';
?>

<div class="contact-layout">
  <!-- Info Panel -->
  <div class="contact-info">
    <h2 style="font-family:'Bebas Neue',sans-serif;font-size:clamp(3rem,5vw,4.5rem);letter-spacing:2px;margin-bottom:16px">
      Get In <span style="color:var(--accent)">Touch</span>
    </h2>
    <p style="color:var(--muted);margin-bottom:48px;line-height:1.7">Got a question, feedback, or just want to say hi? Our team is here Monday to Saturday, 9 AM to 7 PM IST.</p>
    <div class="contact-detail"><div class="c-icon">📍</div><div><div class="c-label">Address</div><div class="c-val">KickOn HQ, 14th Floor, Bandra Kurla Complex, Mumbai — 400051</div></div></div>
    <div class="contact-detail"><div class="c-icon">📞</div><div><div class="c-label">Phone</div><div class="c-val">+91 98765 43210</div></div></div>
    <div class="contact-detail"><div class="c-icon">✉️</div><div><div class="c-label">Email</div><div class="c-val">hello@kickon.com</div></div></div>
    <div class="contact-detail"><div class="c-icon">🕐</div><div><div class="c-label">Support Hours</div><div class="c-val">Mon – Sat: 9:00 AM – 7:00 PM IST</div></div></div>
  </div>

  <!-- Form Panel -->
  <div class="contact-form-wrap">
    <h3 style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:2px;margin-bottom:32px">Send Us a Message</h3>

    <?php if ($success): ?>
      <div class="flash flash-success" style="padding:12px 16px;margin-bottom:24px">Message sent! We'll reply soon. ✉️</div>
    <?php elseif ($error): ?>
      <div class="flash flash-error" style="padding:12px 16px;margin-bottom:24px"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Your Name</label>
        <input type="text" name="name" value="<?= h($_POST['name'] ?? ($user ? $user['first_name'].' '.$user['last_name'] : '')) ?>" placeholder="Ravi Kumar" required>
      </div>
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" value="<?= h($_POST['email'] ?? ($user ? $user['email'] : '')) ?>" placeholder="ravi@email.com" required>
      </div>
      <div class="form-group">
        <label>Subject</label>
        <input type="text" name="subject" value="<?= h($_POST['subject'] ?? '') ?>" placeholder="Order issue / General enquiry">
      </div>
      <div class="form-group">
        <label>Message</label>
        <textarea name="message" placeholder="Tell us how we can help..." required><?= h($_POST['message'] ?? '') ?></textarea>
      </div>
      <button class="btn btn-full" type="submit">Send Message →</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../include/footer.php'; ?>
<script>var BASE_URL='<?= BASE_URL ?>';</script>
