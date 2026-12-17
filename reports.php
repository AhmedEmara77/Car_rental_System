<?php
require 'db.php';
only('staff');
$f = $_GET + ['report'=>'period','from'=>date('Y-m-01'),'to'=>date('Y-m-t'),'customer'=>''];
$reports = [
    'period'=>'Reservations in a period',
    'status'=>'Car status on a day (uses From date)',
    'customer'=>'Customer reservations',
    'payments'=>'Daily payments'
];
top('Reports');
?>
<form method="get" class="grid">
  <label>Report<select name="report">
    <?php foreach ($reports as $key=>$label): ?>
      <option value="<?= e($key) ?>"<?= $f['report']===$key?' selected':'' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select></label>
  <label>From<input type="date" name="from" value="<?= e($f['from']) ?>" required></label>
  <label>To<input type="date" name="to" value="<?= e($f['to']) ?>" required></label>
  <label>Customer<select name="customer"><option value="">Choose customer</option><?php options('SELECT id,name FROM customer ORDER BY name',$f['customer']); ?></select></label>
  <button type="submit">Show report</button>
</form>
<?php
if (!array_key_exists($f['report'], $reports)) {
    echo '<p class="msg">Invalid report type.</p>';
    bottom();
    exit;
}
if ($f['report'] !== 'status' && $f['from'] > $f['to']) {
    echo '<p class="msg">The From date must be before or equal to the To date.</p>';
    bottom();
    exit;
}
$join = 'FROM reservation r JOIN customer cu ON cu.id=r.customer_id JOIN car c ON c.id=r.car_id';
$params = [];
if ($f['report'] === 'period') {
    $sql = "SELECT r.id AS reservation,r.start_date,r.end_date,r.pickup_date,r.return_date,r.status,
            cu.id AS customer_id,cu.name,cu.email,cu.phone,
            c.id AS car_id,c.model,c.year,c.plate,c.color,c.type,c.seats,c.transmission,c.price,c.status AS car_status,
            o.name AS office,po.name AS pickup_office,ro.name AS return_office,r.total_cost
            $join JOIN office o ON o.id=c.office_id
            JOIN office po ON po.id=r.pickup_office_id JOIN office ro ON ro.id=r.return_office_id
            WHERE r.start_date<=? AND r.end_date>=? ORDER BY r.start_date";
    $params = [$f['to'],$f['from']];
} elseif ($f['report'] === 'status') {
    $sql = "SELECT c.id,c.model,c.year,c.plate,c.type,c.seats,c.transmission,
            COALESCE((SELECT l.status FROM car_log l WHERE l.car_id=c.id AND l.changed_on<=?
                      ORDER BY l.changed_on DESC,l.id DESC LIMIT 1),'Not registered yet') AS status
            FROM car c ORDER BY c.id";
    $params = [$f['from']];
} elseif ($f['report'] === 'customer') {
    if ($f['customer'] === '') {
        echo '<p class="msg">Choose a customer to display their reservations.</p>';
        bottom();
        exit;
    }
    $sql = "SELECT cu.name,cu.email,cu.phone,r.id AS reservation,c.model,c.plate,
            r.start_date,r.end_date,r.status,r.total_cost
            $join WHERE cu.id=? ORDER BY r.start_date DESC";
    $params = [(int)$f['customer']];
} else {
    $sql = 'SELECT pay_date,COUNT(*) AS payments,SUM(amount) AS total
            FROM payment WHERE pay_date BETWEEN ? AND ?
            GROUP BY pay_date ORDER BY pay_date';
    $params = [$f['from'],$f['to']];
}
table(q($sql,$params)->fetch_all(MYSQLI_ASSOC));
bottom();
