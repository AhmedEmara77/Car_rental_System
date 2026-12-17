<?php
session_start();
date_default_timezone_set('Africa/Cairo');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$db = new mysqli('localhost', 'root', '', 'car_system');
$db->set_charset('utf8mb4');

function q($sql, $params = []) {
    global $db;
    return $db->execute_query($sql, $params);
}
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function only($role) {
    if (empty($_SESSION[$role])) {
        header('Location: login.php');
        exit;
    }
}
function top($title, $msg = '') {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>'.e($title).' - Car Rental</title><link rel="stylesheet" href="style.css">';
    echo '</head><body><nav><b>Car Rental</b><a href="index.php">Search cars</a>';
    if (!empty($_SESSION['staff'])) {
        echo '<a href="cars.php">Cars</a><a href="rentals.php">Rentals</a><a href="reports.php">Reports</a>';
    }
    if (empty($_SESSION['staff']) && empty($_SESSION['customer'])) {
        echo '<a href="register.php">Register</a><a href="login.php">Login</a>';
    } else {
        echo '<a href="login.php?logout=1">Logout</a>';
    }
    echo '</nav><main><h1>'.e($title).'</h1>';
    if ($msg !== '') echo '<p class="msg">'.e($msg).'</p>';
}
function bottom() {
    echo '</main><footer>Car Rental Management System</footer></body></html>';
}
function table($rows) {
    if (!$rows) {
        echo '<p class="empty">No results found.</p>';
        return;
    }
    echo '<div class="scroll"><table><thead><tr>';
    foreach (array_keys($rows[0]) as $heading) echo '<th>'.e($heading).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $value) echo '<td>'.e($value ?? '').'</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
function options($sql, $selected = '') {
    foreach (q($sql) as $row) {
        echo '<option value="'.e($row['id']).'"'.((string)$row['id'] === (string)$selected ? ' selected' : '').'>'.e($row['name']).'</option>';
    }
}
