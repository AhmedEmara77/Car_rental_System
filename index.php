<?php
require 'db.php';
$msg = '';
$today = date('Y-m-d');
$f = $_REQUEST + [
    'model'=>'', 'year'=>'', 'plate'=>'', 'color'=>'', 'office'=>'',
    'type'=>'', 'seats'=>'', 'transmission'=>'', 'pickup'=>'', 'return'=>'',
    'price'=>'', 'start'=>$today, 'end'=>date('Y-m-d', strtotime('+1 day'))
];
$validDates = preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['start']) &&
              preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['end']) &&
              $f['start'] >= $today && $f['end'] > $f['start'];

$free = "c.status <> 'Out of service' AND NOT EXISTS (
    SELECT 1 FROM reservation r
    WHERE r.car_id=c.id AND r.status IN ('Reserved','Picked up')
    AND r.start_date < ? AND r.end_date > ?
)";

if (isset($_POST['car'])) {
    only('customer');
    if (!$validDates) {
        $msg = 'Please choose valid future rental dates.';
    } else {
        try {
            $db->begin_transaction();
            // Locking the car row prevents two customers booking it simultaneously.
            q('SELECT id FROM car WHERE id=? FOR UPDATE', [(int)$_POST['car']]);
            $car = q("SELECT c.id,c.price,c.office_id FROM car c WHERE c.id=? AND $free",
                [(int)$_POST['car'], $f['end'], $f['start']])->fetch_assoc();
            $pickup = (int)($_POST['pickup'] ?? 0);
            $return = (int)($_POST['return'] ?? 0);
            $offices = q('SELECT COUNT(*) AS n FROM office WHERE id IN (?,?)', [$pickup,$return])->fetch_assoc()['n'];
            if ($car && $offices == count(array_unique([$pickup,$return]))) {
                $days = (new DateTime($f['start']))->diff(new DateTime($f['end']))->days;
                $total = $days * $car['price'];
                q('INSERT INTO reservation(customer_id,car_id,start_date,end_date,pickup_office_id,return_office_id,total_cost) VALUES (?,?,?,?,?,?,?)',
                    [$_SESSION['customer'], $car['id'], $f['start'], $f['end'], $pickup, $return, $total]);
                $db->commit();
                $msg = "Reservation confirmed: $days day(s), total EGP ".number_format($total,2).'. Pay at the office on return.';
            } elseif ($car) {
                $db->rollback();
                $msg = 'Please choose valid pickup and return offices.';
            } else {
                $db->rollback();
                $msg = 'This car is not available for the selected dates.';
            }
        } catch (Throwable $ex) {
            if ($db->errno === 0) { /* transaction may already be closed */ }
            try { $db->rollback(); } catch (Throwable $ignored) {}
            $msg = 'The reservation could not be completed. Please try again.';
        }
    }
}

top('Search available cars', $msg);
echo '<form class="grid" method="get">';
foreach (['model'=>'text','year'=>'number','plate'=>'text','color'=>'text','type'=>'text','seats'=>'number','price'=>'number','start'=>'date','end'=>'date'] as $name=>$type) {
    $label = $name === 'price' ? 'Maximum price per day (EGP)' : ucfirst($name);
    echo '<label>'.e($label).'<input type="'.e($type).'" name="'.e($name).'" value="'.e($f[$name]).'"></label>';
}
echo '<label>Transmission<select name="transmission"><option value="">Any</option>';
foreach (['Automatic','Manual'] as $t) echo '<option'.($f['transmission']===$t?' selected':'').'>'.e($t).'</option>';
echo '</select></label>';
echo '<label>Office<select name="office"><option value="">All offices</option>';
options('SELECT id,name FROM office ORDER BY name', $f['office']);
echo '</select></label><button type="submit">Search</button></form>';

if (!$validDates) {
    echo '<p class="msg">Choose a start date from today and an end date later than the start date.</p>';
    bottom();
    exit;
}

$sql = "SELECT c.id,c.model,c.year,c.plate,c.color,c.type,c.seats,c.transmission,c.price,o.name AS office,c.office_id
        FROM car c JOIN office o ON o.id=c.office_id WHERE $free";
$params = [$f['end'], $f['start']];
$filters = [
    'model'=>'c.model LIKE ?', 'year'=>'c.year = ?', 'plate'=>'c.plate LIKE ?',
    'color'=>'c.color LIKE ?', 'type'=>'c.type LIKE ?', 'seats'=>'c.seats = ?', 'transmission'=>'c.transmission = ?', 'office'=>'c.office_id = ?', 'price'=>'c.price <= ?'
];
foreach ($filters as $name=>$condition) {
    if ($f[$name] === '') continue;
    $sql .= " AND $condition";
    $params[] = in_array($name, ['model','plate','color','type'], true) ? '%'.$f[$name].'%' : $f[$name];
}
$sql .= ' ORDER BY c.price ASC';
$days = (new DateTime($f['start']))->diff(new DateTime($f['end']))->days;
echo '<div class="cards">';
$found = false;
foreach (q($sql, $params) as $car) {
    $found = true;
    echo '<article class="card"><h3>'.e($car['model']).' '.e($car['year']).'</h3>';
    echo '<p>'.e($car['color']).' · Plate: '.e($car['plate']).'<br>'.e($car['office']).' office</p>';
    echo '<p>'.e($car['type']).' · '.e($car['seats']).' seats · '.e($car['transmission']).'</p>';
    echo '<p class="price">EGP '.e($car['price']).' / day<br>Total: EGP '.e(number_format($days*$car['price'],2)).' ('.e($days).' day(s))</p>';
    if (!empty($_SESSION['customer'])) {
        echo '<form method="post"><input type="hidden" name="car" value="'.e($car['id']).'">';
        echo '<label>Pickup office<select name="pickup">'; options('SELECT id,name FROM office ORDER BY name', $car['office_id']); echo '</select></label>';
        echo '<label>Return office<select name="return">'; options('SELECT id,name FROM office ORDER BY name', $car['office_id']); echo '</select></label>';
        echo '<input type="hidden" name="start" value="'.e($f['start']).'"><input type="hidden" name="end" value="'.e($f['end']).'">';
        echo '<button type="submit">Reserve this car</button></form>';
    } else {
        echo '<a href="login.php">Log in to reserve</a>';
    }
    echo '</article>';
}
if (!$found) echo '<p class="empty">No cars match your search and dates.</p>';
echo '</div>';
bottom();
