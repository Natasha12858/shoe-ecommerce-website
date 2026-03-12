<?php
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');
startSession();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'add_to_cart':
        if (!isLoggedIn()) { echo json_encode(['success'=>false,'message'=>'Please login to add items to cart.']); break; }
        $uid = (int)$_SESSION['user_id'];
        $pid = (int)($_POST['product_id'] ?? 0);
        if (!$pid) { echo json_encode(['success'=>false,'message'=>'Invalid product.']); break; }
        $db   = getDB();
        $chk  = $db->prepare('SELECT id,quantity FROM cart WHERE user_id=? AND product_id=?');
        $chk->bind_param('ii', $uid, $pid); $chk->execute();
        $row  = $chk->get_result()->fetch_assoc();
        if ($row) {
            $nq = $row['quantity'] + 1;
            $u  = $db->prepare('UPDATE cart SET quantity=? WHERE id=?');
            $u->bind_param('ii', $nq, $row['id']); $u->execute();
        } else {
            $i = $db->prepare('INSERT INTO cart (user_id,product_id) VALUES (?,?)');
            $i->bind_param('ii', $uid, $pid); $i->execute();
        }
        $cnt = $db->prepare('SELECT COALESCE(SUM(quantity),0) FROM cart WHERE user_id=?');
        $cnt->bind_param('i', $uid); $cnt->execute();
        $count = (int)$cnt->get_result()->fetch_row()[0];
        echo json_encode(['success'=>true,'message'=>'Added to cart! 👟','cart_count'=>$count]);
        break;

    case 'remove_from_cart':
        if (!isLoggedIn()) { echo json_encode(['success'=>false]); break; }
        $uid = (int)$_SESSION['user_id'];
        $cid = (int)($_POST['cart_id'] ?? 0);
        $db  = getDB();
        $s   = $db->prepare('DELETE FROM cart WHERE id=? AND user_id=?');
        $s->bind_param('ii', $cid, $uid); $ok = $s->execute();
        echo json_encode(['success'=>$ok]);
        break;

    case 'update_cart_qty':
        if (!isLoggedIn()) { echo json_encode(['success'=>false]); break; }
        $uid = (int)$_SESSION['user_id'];
        $cid = (int)($_POST['cart_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $db  = getDB();
        $s   = $db->prepare('UPDATE cart SET quantity=? WHERE id=? AND user_id=?');
        $s->bind_param('iii', $qty, $cid, $uid); $ok = $s->execute();
        echo json_encode(['success'=>$ok]);
        break;

    case 'cancel_order':
        if (!isLoggedIn()) { echo json_encode(['success'=>false,'message'=>'Not logged in.']); break; }
        $uid  = (int)$_SESSION['user_id'];
        $code = trim($_POST['order_code'] ?? '');
        $db   = getDB();
        $s    = $db->prepare("UPDATE orders SET status='cancelled' WHERE order_code=? AND user_id=? AND status='processing'");
        $s->bind_param('si', $code, $uid); $s->execute();
        $ok = $s->affected_rows > 0;
        echo json_encode(['success'=>$ok,'message'=>$ok?'Order cancelled.':'Cannot cancel — order is not in processing status.']);
        break;

    case 'track_order':
        $code = strtoupper(trim($_POST['code'] ?? $_GET['code'] ?? ''));
        $code = ltrim($code, '#');
        if (!$code) { echo json_encode(['found'=>false]); break; }
        $db   = getDB();
        $stmt = $db->prepare('SELECT o.order_code,o.status,o.created_at, GROUP_CONCAT(p.name SEPARATOR ", ") AS products FROM orders o JOIN order_items oi ON oi.order_id=o.id JOIN products p ON p.id=oi.product_id WHERE o.order_code=? GROUP BY o.id');
        $stmt->bind_param('s', $code); $stmt->execute();
        $row  = $stmt->get_result()->fetch_assoc();
        if (!$row) { echo json_encode(['found'=>false]); break; }
        echo json_encode(['found'=>true,'order'=>$row]);
        break;

    default:
        echo json_encode(['error'=>'Unknown action: ' . htmlspecialchars($action)]);
}
