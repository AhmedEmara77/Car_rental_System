<?php
require 'db.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || strlen($password) < 8) {
        $msg = 'Please enter valid details. Password must contain at least 8 characters.';
    } else {
        try {
            q('INSERT INTO customer(name,email,phone,password) VALUES (?,?,?,?)',
                [$name,$email,$phone,password_hash($password, PASSWORD_DEFAULT)]);
            $msg = 'Account created successfully. You can log in now.';
        } catch (mysqli_sql_exception $ex) {
            $msg = $ex->getCode() === 1062 ? 'This email is already registered.' : 'Could not create the account.';
        }
    }
}
top('Create customer account', $msg);
?>
<form method="post" class="box">
  <label>Full name<input name="name" maxlength="100" required></label>
  <label>Email<input type="email" name="email" maxlength="100" required></label>
  <label>Phone<input name="phone" maxlength="20" required></label>
  <label>Password<input type="password" name="password" minlength="8" required></label>
  <button type="submit">Register</button>
</form>
<?php bottom(); ?>
