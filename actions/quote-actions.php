<?php
/**
 * actions/quote-actions.php — Quote Request Processing Handler (POST)
 * Demonstrates:
 *   - $_POST handling
 *   - switch statement for action dispatch
 *   - if-else statement for status validation
 *   - Dual client & server-side validation
 *   - Prepared PDO statements (INSERT, UPDATE, DELETE)
 *   - Role-Based Access Control
 *   - Activity logging
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/quotes.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// Support raw JSON payloads as well as standard FormData
$raw_json = file_get_contents('php://input');
if (!empty($raw_json)) {
    $json_data = json_decode($raw_json, true);
    if (is_array($json_data)) {
        $_POST = array_merge($_POST, $json_data);
    }
}

$action = $_POST['action'] ?? '';

if (in_array($action, ['update_status', 'assign', 'delete'], true)) {
    require_once __DIR__ . '/../auth/guard.php';
    require_staff_form_token('/pages/quotes.php');
}

if (!$pdo) {
    if (isset($_POST['is_ajax']) && $_POST['is_ajax'] === '1') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database connection unavailable.']);
        exit;
    }
    set_flash('danger', 'Database connection not available.');
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// -------------------------------------------------------------
// Action Routing using switch statement (Required PHP Construct)
// -------------------------------------------------------------
switch ($action) {

    // =========================================================
    // 1. PUBLIC QUOTE SUBMISSION (From Modal or Contact Form)
    // =========================================================
    case 'submit':
        $customer_name = trim($_POST['name'] ?? $_POST['customer_name'] ?? '');
        $company       = trim($_POST['company'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $phone         = trim($_POST['phone'] ?? '');
        $product_type  = trim($_POST['product_type'] ?? '');
        $budget        = trim($_POST['budget'] ?? '');
        $deadline      = !empty($_POST['deadline']) ? $_POST['deadline'] : null;
        $details       = trim($_POST['details'] ?? '');
        $product_id    = !empty($_POST['product_id']) ? (int)$_POST['product_id'] : null;
        $is_ajax       = isset($_POST['is_ajax']) && $_POST['is_ajax'] === '1';
        $customization = implode(', ', array_intersect_key(
            QUOTE_CUSTOMIZATIONS,
            array_flip(array_filter((array)($_POST['customization'] ?? []), 'is_string'))
        ));
        $source = $_POST['source'] ?? '';
        $source = is_string($source) && isset(QUOTE_SOURCES[$source]) ? $source : null;

        // Server-Side Validation (Dual Validation: Server Side)
        $errors = [];
        if (mb_strlen($customer_name, 'UTF-8') < 2) {
            $errors['name'] = 'Enter at least two characters for your full name.';
        } elseif (mb_strlen($customer_name, 'UTF-8') > 100) {
            $errors['name'] = 'Your full name must be 100 characters or fewer.';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif (strlen($email) > 100) {
            $errors['email'] = 'Your email address must be 100 characters or fewer.';
        }

        $qty_input = $_POST['quantity'] ?? '100';
        $qty_raw = is_string($qty_input) || is_int($qty_input) ? trim((string)$qty_input) : '';
        $quantity = 0;
        $quantity_range = null;
        if (preg_match('/^(\d{1,10})(?:\s*-\s*(\d{1,10})|(\+))?$/D', $qty_raw, $qty)) {
            $quantity = (int)$qty[1];
            if (!empty($qty[3])) {
                $quantity_range = $quantity . '+';
            } elseif (isset($qty[2]) && $qty[2] !== '') {
                $upper = (int)$qty[2];
                if ($upper < $quantity || $upper > 2147483647) {
                    $quantity = 0;
                } else {
                    $quantity_range = $quantity . '-' . $upper;
                }
            }
        }
        $min_qty = max(1, (int)setting('quote_min_qty'));
        if ($quantity < $min_qty || $quantity > 2147483647) {
            $errors['quantity'] = 'Choose a valid quantity of at least ' . number_format($min_qty) . ' pieces.';
        }
        $is_staff_session = in_array($_SESSION['user_role'] ?? '', ['admin', 'staff'], true);
        if (setting_on('maintenance_mode') && !$is_staff_session) {
            $errors = ['form' => setting('maintenance_message')];
        }

        if (!empty($errors)) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => array_values($errors), 'field' => array_key_first($errors)]);
                exit;
            }
            $_SESSION['quote_errors'] = array_values($errors);
            $_SESSION['quote_data']   = $_POST;
            header('Location: ' . BASE_URL . '/index.php?quote=error#quote-modal');
            exit;
        }

        // Only link to a product that actually exists (FK quote_requests.product_id → products.id)
        if ($product_id !== null) {
            $chk = $pdo->prepare('SELECT id FROM products WHERE id = :id LIMIT 1');
            $chk->execute([':id' => $product_id]);
            if (!$chk->fetchColumn()) {
                $product_id = null;
            }
        }

        // Insert quote using prepared statement (INSERT requirement)
        $sql = 'INSERT INTO quote_requests
            (product_id, customer_name, company, organization_id, email, phone, product_type, quantity,
             quantity_range, budget, deadline, details, customization, referral_source, status)
            VALUES
            (:product_id, :customer_name, :company, :organization_id, :email, :phone, :product_type, :quantity,
             :quantity_range, :budget, :deadline, :details, :customization, :source, :status)';

        try {
            $pdo->beginTransaction();

            // Create or reuse the organization in the same transaction as the inquiry.
            $org_id = null;
            if ($company !== '') {
                $org = $pdo->prepare("INSERT INTO organizations (name, type, contact_email)
                                      VALUES (:name, 'client', :email)
                                      ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)");
                $org->execute([':name' => $company, ':email' => $email]);
                $org_id = $pdo->lastInsertId();
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':product_id'      => $product_id,
                ':customer_name'   => $customer_name,
                ':company'         => $company,
                ':organization_id' => $org_id,
                ':email'           => $email,
                ':phone'           => $phone,
                ':product_type'    => $product_type,
                ':quantity'        => $quantity,
                ':quantity_range'  => $quantity_range,
                ':budget'          => $budget,
                ':deadline'        => $deadline,
                ':details'         => $details,
                ':customization'   => $customization !== '' ? $customization : null,
                ':source'          => $source,
                ':status'          => 'new',
            ]);
            $new_id = $pdo->lastInsertId();

            $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (:uid, :act, :type, :eid, :details, :ip)');
            $log->execute([
                ':uid'     => isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
                ':act'     => 'submit_quote',
                ':type'    => 'quote',
                ':eid'     => $new_id,
                ':details' => "New quote request #{$new_id} from {$customer_name} ({$company})",
                ':ip'      => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);
            $pdo->commit();
        } catch (PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Quote submission failed (SQLSTATE ' . $error->getCode() . ')');
            $message = 'We could not save your quote request. Please try again.';
            if ($is_ajax) {
                header('Content-Type: application/json');
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => $message]);
                exit;
            }
            set_flash('danger', $message);
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }

        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Quote request submitted successfully!', 'id' => $new_id]);
            exit;
        }

        set_flash('success', "Thank you, {$customer_name}! Your quote request has been received (Ref #{$new_id}). We'll get back to you within 24 hours.");
        header('Location: ' . BASE_URL . '/index.php?quote=success');
        exit;

    // =========================================================
    // 2. UPDATE QUOTE STATUS (Admin & Staff)
    // =========================================================
    case 'update_status':
        $quote_id = (int)($_POST['id'] ?? 0);
        $new_status = $_POST['status'] ?? '';

        $allowed_statuses = ['new', 'reviewing', 'quoted', 'accepted', 'declined'];
        if ($quote_id <= 0 || !in_array($new_status, $allowed_statuses, true)) {
            set_flash('danger', 'Invalid quote ID or status value.');
            header('Location: ' . BASE_URL . '/pages/quotes.php');
            exit;
        }

        // UPDATE quote status using prepared statement
        $update = $pdo->prepare('UPDATE quote_requests SET status = :status WHERE id = :id');
        $update->execute([':status' => $new_status, ':id' => $quote_id]);

        // Audit log
        $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (:uid, :act, :type, :eid, :details, :ip)');
        $log->execute([
            ':uid'     => $current_user_id,
            ':act'     => 'update_quote',
            ':type'    => 'quote',
            ':eid'     => $quote_id,
            ':details' => "Quote #{$quote_id} status updated to '{$new_status}' by {$current_user_name}",
            ':ip'      => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);

        set_flash('success', "Quote #{$quote_id} status updated to '" . ucfirst($new_status) . "'.");
        header('Location: ' . BASE_URL . '/pages/quotes.php');
        exit;

    // =========================================================
    // 3. ASSIGN QUOTE TO STAFF (Admin Only)
    // =========================================================
    case 'assign':
        if ($current_user_role !== 'admin') {
            set_flash('danger', 'Only administrators can assign quotes.');
            header('Location: ' . BASE_URL . '/pages/quotes.php');
            exit;
        }

        $quote_id    = (int)($_POST['id'] ?? 0);
        $assigned_to = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;

        $update = $pdo->prepare('UPDATE quote_requests SET assigned_to = :assigned WHERE id = :id');
        $update->execute([':assigned' => $assigned_to, ':id' => $quote_id]);

        // Audit log
        $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (:uid, :act, :type, :eid, :details, :ip)');
        $log->execute([
            ':uid'     => $current_user_id,
            ':act'     => 'assign_quote',
            ':type'    => 'quote',
            ':eid'     => $quote_id,
            ':details' => "Quote #{$quote_id} assigned to user ID " . ($assigned_to ?? 'unassigned'),
            ':ip'      => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);

        set_flash('success', "Quote #{$quote_id} assignment updated.");
        header('Location: ' . BASE_URL . '/pages/quotes.php');
        exit;

    // =========================================================
    // 4. DELETE QUOTE (Admin Only)
    // =========================================================
    case 'delete':
        if ($current_user_role !== 'admin') {
            set_flash('danger', 'Only administrators can delete quote records.');
            header('Location: ' . BASE_URL . '/pages/quotes.php');
            exit;
        }

        $quote_id = (int)($_POST['id'] ?? 0);
        if ($quote_id <= 0) {
            set_flash('danger', 'Invalid quote ID.');
            header('Location: ' . BASE_URL . '/pages/quotes.php');
            exit;
        }

        $del = $pdo->prepare('DELETE FROM quote_requests WHERE id = :id');
        $del->execute([':id' => $quote_id]);

        // Audit log
        $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (:uid, :act, :type, :eid, :details, :ip)');
        $log->execute([
            ':uid'     => $current_user_id,
            ':act'     => 'delete_quote',
            ':type'    => 'quote',
            ':eid'     => $quote_id,
            ':details' => "Deleted quote request #{$quote_id}",
            ':ip'      => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);

        set_flash('success', "Quote request #{$quote_id} was removed.");
        header('Location: ' . BASE_URL . '/pages/quotes.php');
        exit;

    // =========================================================
    // DEFAULT: UNKNOWN ACTION
    // =========================================================
    default:
        set_flash('danger', 'Unknown quote action.');
        header('Location: ' . BASE_URL . '/pages/quotes.php');
        exit;
}
