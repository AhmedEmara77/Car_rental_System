<?php
require 'db.php';
only('staff');
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservationId = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    try {
        $db->begin_transaction();
        $r = q('SELECT r.*,c.status AS car_status,c.price,CURDATE() AS today
                FROM reservation r JOIN car c ON c.id=r.car_id
                WHERE r.id=? FOR UPDATE', [$reservationId])->fetch_assoc();
        if (!$r) {
            throw new InvalidArgumentException('Reservation not found.');
        }
        if ($action === 'Pick up' && $r['status'] === 'Reserved' &&
            $r['car_status'] === 'Active' && $r['today'] >= $r['start_date'] && $r['today'] < $r['end_date']) {
            q("UPDATE reservation SET status='Picked up',pickup_date=CURDATE() WHERE id=?", [$reservationId]);
            q("UPDATE car SET status='Rented' WHERE id=?", [$r['car_id']]);
            q("INSERT INTO car_log(car_id,status,changed_on) VALUES (?,'Rented',CURDATE())", [$r['car_id']]);
            $msg = 'Car pickup recorded.';
        } elseif ($action === 'Return' && $r['status'] === 'Picked up') {
            q("UPDATE reservation SET status='Returned',return_date=CURDATE() WHERE id=?", [$reservationId]);
            q("UPDATE car SET status='Active' WHERE id=?", [$r['car_id']]);
            q("INSERT INTO car_log(car_id,status,changed_on) VALUES (?,'Active',CURDATE())", [$r['car_id']]);
            $msg = 'Car return recorded.';
        } elseif ($action === 'Pay' && $r['status'] === 'Returned' &&
                  !q('SELECT id FROM payment WHERE reservation_id=?', [$reservationId])->num_rows) {
            q('INSERT INTO payment(reservation_id,amount,pay_date)
               SELECT id,GREATEST(1,DATEDIFF(return_date,pickup_date))*?,CURDATE()
               FROM reservation WHERE id=?', [$r['price'],$reservationId]);
            $msg = 'Payment recorded successfully.';
        } else {
            $msg = 'This action is not allowed for the current reservation status or dates.';
        }
        $db->commit();
    } catch (InvalidArgumentException $ex) {
        try { $db->rollback(); } catch (Throwable $ignored) {}
        $msg = $ex->getMessage();
    } catch (Throwable $ex) {
        try { $db->rollback(); } catch (Throwable $ignored) {}
        $msg = 'The action could not be completed. Please try again.';
    }
}
top('Rental operations', $msg);
echo '<div class="scroll"><table><thead><tr><th>#</th><th>Customer</th><th>Car</th><th>From</th><th>To</th><th>Pickup office</th><th>Return office</th><th>Est. cost</th><th>Status</th><th>Payment</th><th>Action</th></tr></thead><tbody>';
foreach (q('SELECT r.*,cu.name,c.model,c.plate,p.amount,po.name AS pickup_name,ro.name AS return_name
            FROM reservation r JOIN customer cu ON cu.id=r.customer_id
            JOIN car c ON c.id=r.car_id
            JOIN office po ON po.id=r.pickup_office_id JOIN office ro ON ro.id=r.return_office_id
            LEFT JOIN payment p ON p.reservation_id=r.id
            ORDER BY r.id DESC') as $r) {
    echo '<tr><td>'.e($r['id']).'</td><td>'.e($r['name']).'</td><td>'.e($r['model'].' - '.$r['plate']).'</td>';
    echo '<td>'.e($r['start_date']).'</td><td>'.e($r['end_date']).'</td><td>'.e($r['pickup_name']).'</td><td>'.e($r['return_name']).'</td><td>EGP '.e($r['total_cost']).'</td><td>'.e($r['status']).'</td>';
    echo '<td>'.($r['amount'] !== null ? 'EGP '.e($r['amount']) : 'Not paid').'</td><td>';
    if ($r['amount'] !== null) {
        echo 'Completed';
    } else {
        $next = ['Reserved'=>'Pick up','Picked up'=>'Return','Returned'=>'Pay'][$r['status']] ?? '';
        if ($next !== '') {
            echo '<form method="post"><input type="hidden" name="id" value="'.e($r['id']).'">';
            echo '<button name="action" value="'.e($next).'">'.e($next).'</button></form>';
        }
    }
    echo '</td></tr>';
}
echo '</tbody></table></div>';
bottom();
