<?php
require 'db.php';
only('staff');
$msg = '';
$statuses = ['Active','Out of service','Rented'];
$types = ['Sedan','SUV','Hatchback','Van','Pickup','Sports'];

// Reads and validates the car form (used by both "add" and "edit").
function carInput() {
    $c = [
        'model' => trim($_POST['model'] ?? ''),
        'year' => (int)($_POST['year'] ?? 0),
        'plate' => trim($_POST['plate'] ?? ''),
        'color' => trim($_POST['color'] ?? ''),
        'price' => (float)($_POST['price'] ?? 0),
        'office' => (int)($_POST['office'] ?? 0),
        'type' => trim($_POST['type'] ?? ''),
        'seats' => (int)($_POST['seats'] ?? 0),
        'trans' => $_POST['transmission'] ?? '',
    ];
    if ($c['model'] === '' || $c['year'] < 1990 || $c['year'] > ((int)date('Y')+1) || $c['plate'] === '' ||
        $c['color'] === '' || $c['price'] <= 0 || $c['office'] <= 0 || $c['type'] === '' ||
        $c['seats'] < 1 || $c['seats'] > 20 || !in_array($c['trans'], ['Automatic','Manual'], true)) {
        throw new InvalidArgumentException('Please enter valid car information.');
    }
    return $c;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['add'])) {
            $c = carInput();
            $db->begin_transaction();
            q('INSERT INTO car(model,year,plate,color,price,office_id,type,seats,transmission) VALUES (?,?,?,?,?,?,?,?,?)',
                [$c['model'],$c['year'],$c['plate'],$c['color'],$c['price'],$c['office'],$c['type'],$c['seats'],$c['trans']]);
            $carId = $db->insert_id;
            q("INSERT INTO car_log(car_id,status,changed_on) VALUES (?,'Active',CURDATE())", [$carId]);
            $db->commit();
            $msg = 'Car added successfully.';
        } elseif (isset($_POST['save'])) {
            $c = carInput();
            $carId = (int)($_POST['id'] ?? 0);
            q('UPDATE car SET model=?,year=?,plate=?,color=?,price=?,office_id=?,type=?,seats=?,transmission=? WHERE id=?',
                [$c['model'],$c['year'],$c['plate'],$c['color'],$c['price'],$c['office'],$c['type'],$c['seats'],$c['trans'],$carId]);
            $msg = 'Car information updated.';
        } elseif (isset($_POST['update'])) {
            $carId = (int)($_POST['car'] ?? 0);
            $status = $_POST['status'] ?? '';
            if (!in_array($status, $statuses, true)) {
                throw new InvalidArgumentException('Invalid car status.');
            }
            $db->begin_transaction();
            $car = q('SELECT status FROM car WHERE id=? FOR UPDATE', [$carId])->fetch_assoc();
            if (!$car) throw new InvalidArgumentException('Car not found.');
            $pickedUp = q("SELECT id FROM reservation WHERE car_id=? AND status='Picked up' LIMIT 1", [$carId])->num_rows > 0;
            $booked = q("SELECT id FROM reservation WHERE car_id=? AND status IN ('Reserved','Picked up') AND end_date>CURDATE() LIMIT 1", [$carId])->num_rows > 0;
            if ($car['status'] === $status) {
                $msg = 'The car already has this status.';
                $db->rollback();
            } elseif ($car['status'] === 'Rented' && $pickedUp) {
                $msg = 'This car is on an active rental. Record the return from the Rentals page first.';
                $db->rollback();
            } elseif ($status === 'Out of service' && $booked) {
                $msg = 'This car has an active or upcoming reservation.';
                $db->rollback();
            } else {
                q('UPDATE car SET status=? WHERE id=?', [$status,$carId]);
                q('INSERT INTO car_log(car_id,status,changed_on) VALUES (?,?,CURDATE())', [$carId,$status]);
                $db->commit();
                $msg = 'Car status updated.';
            }
        }
    } catch (InvalidArgumentException $ex) {
        try { $db->rollback(); } catch (Throwable $ignored) {}
        $msg = $ex->getMessage();
    } catch (mysqli_sql_exception $ex) {
        try { $db->rollback(); } catch (Throwable $ignored) {}
        $msg = $ex->getCode() === 1062 ? 'This plate number is already registered.' : 'Could not save the car information.';
    }
}
$edit = isset($_GET['edit']) ? q('SELECT * FROM car WHERE id=?', [(int)$_GET['edit']])->fetch_assoc() : null;

// Form fields shared by "add" and "edit"; $v holds the current values.
function carFields($v, $types) {
    $y = e((int)date('Y')+1);
    echo '<label>Model<input name="model" maxlength="50" required value="'.e($v['model'] ?? '').'"></label>';
    echo '<label>Year<input type="number" name="year" min="1990" max="'.$y.'" required value="'.e($v['year'] ?? '').'"></label>';
    echo '<label>Plate ID<input name="plate" maxlength="20" required value="'.e($v['plate'] ?? '').'"></label>';
    echo '<label>Color<input name="color" maxlength="20" required value="'.e($v['color'] ?? '').'"></label>';
    echo '<label>Type<select name="type">';
    foreach ($types as $t) echo '<option'.(($v['type'] ?? '') === $t ? ' selected' : '').'>'.e($t).'</option>';
    echo '</select></label>';
    echo '<label>Seats<input type="number" name="seats" min="1" max="20" required value="'.e($v['seats'] ?? 5).'"></label>';
    echo '<label>Transmission<select name="transmission">';
    foreach (['Automatic','Manual'] as $t) echo '<option'.(($v['transmission'] ?? '') === $t ? ' selected' : '').'>'.e($t).'</option>';
    echo '</select></label>';
    echo '<label>Price per day (EGP)<input type="number" name="price" min="1" step="0.01" required value="'.e($v['price'] ?? '').'"></label>';
    echo '<label>Office<select name="office" required>';
    options('SELECT id,name FROM office ORDER BY name', $v['office_id'] ?? '');
    echo '</select></label>';
}

top('Car management', $msg);
?>
<h2>Register a new car</h2>
<form method="post" class="grid">
  <?php carFields([], $types); ?>
  <button type="submit" name="add">Add car</button>
</form>

<h2>Edit car data</h2>
<form method="get" class="grid">
  <label>Car<select name="edit" required><?php options("SELECT id,CONCAT(model,' - ',plate) AS name FROM car ORDER BY model", $edit['id'] ?? ''); ?></select></label>
  <button type="submit">Load car data</button>
</form>
<?php if ($edit): ?>
<form method="post" class="grid" style="margin-top:1rem">
  <input type="hidden" name="id" value="<?= e($edit['id']) ?>">
  <?php carFields($edit, $types); ?>
  <button type="submit" name="save">Save changes</button>
</form>
<?php endif; ?>

<h2>Update car status</h2>
<form method="post" class="grid">
  <label>Car<select name="car" required><?php options("SELECT id,CONCAT(model,' - ',plate,' (',status,')') AS name FROM car ORDER BY model"); ?></select></label>
  <label>New status<select name="status"><?php foreach ($statuses as $s) echo '<option value="'.e($s).'">'.e($s).'</option>'; ?></select></label>
  <button type="submit" name="update">Update status</button>
</form>

<h2>Registered cars</h2>
<?php table(q('SELECT c.id,c.model,c.year,c.plate,c.color,c.type,c.seats,c.transmission,c.price,o.name AS office,c.status FROM car c JOIN office o ON o.id=c.office_id ORDER BY c.id DESC')->fetch_all(MYSQLI_ASSOC)); ?>
<?php bottom(); ?>
