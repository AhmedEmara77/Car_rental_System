<?php
require 'db.php';
if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: index.php');
    exit;
}
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email === 'admin' && $password === 'admin123') {
        session_regenerate_id(true);
        $_SESSION = ['staff'=>true];
        header('Location: cars.php');
        exit;
    }
    $user = q('SELECT id,password FROM customer WHERE email=?', [$email])->fetch_assoc();
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION = ['customer'=>(int)$user['id']];
        header('Location: index.php');
        exit;
    }
    $msg = 'Wrong email or password.';
}
top('Login', $msg);
?>
<form method="post" class="box">
  <label>Email<input type="text" name="email" required autocomplete="username"></label>
  <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
  <button type="submit">Log in</button>
  <p class="hint">Staff demo: username <b>admin</b>, password <b>admin123</b>.</p>
</form>
<?php bottom(); ?>
