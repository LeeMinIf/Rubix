<?php
// ============================================
// RUBIX BOOKING HANDLER
// ============================================
// IMPORTANT: Update these settings before use
// ============================================

// --- DATABASE CONFIG ---
// Update these with your cPanel MySQL details
$db_host = 'localhost';
$db_name = 'hanawasi_bookings_rubix';
$db_user = 'hanawasi_rubix_admin';
$db_pass = 'FaridisRubix';

// --- EMAIL CONFIG ---
$rubix_email = 'info@rubix.com.my';
$rubix_name  = 'Rubix Technology';

// ============================================
// DO NOT EDIT BELOW THIS LINE
// ============================================

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

// Sanitize input
function clean($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Get form data
$plan    = clean($_POST['plan'] ?? '');
$name    = clean($_POST['name'] ?? '');
$email   = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$phone   = clean($_POST['phone'] ?? '');
$company = clean($_POST['company'] ?? '');
$message = clean($_POST['message'] ?? '');

// Validate required fields
if (empty($plan) || empty($name) || empty($email) || empty($phone)) {
    header('Location: booking.html?error=missing');
    exit;
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: booking.html?error=email');
    exit;
}

// --- SAVE TO DATABASE ---
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("INSERT INTO bookings (plan, name, email, phone, company, message, submitted_at, status) VALUES (?, ?, ?, ?, ?, ?, NOW(), 'new')");
    $stmt->execute([$plan, $name, $email, $phone, $company, $message]);

} catch (PDOException $e) {
    // If database fails, still send email but log error
    error_log("Rubix Booking DB Error: " . $e->getMessage());
}

// --- SEND EMAIL TO RUBIX ---
$subject = "New Booking - $plan";

$email_body = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px;'>
    <div style='max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden;'>
        <div style='background: #000; color: white; padding: 25px 30px;'>
            <h2 style='margin: 0; font-size: 20px;'>New Booking Request</h2>
        </div>
        <div style='padding: 30px;'>
            <div style='background: #f8f8f8; border-radius: 8px; padding: 15px 20px; margin-bottom: 20px;'>
                <p style='margin: 0; color: #888; font-size: 12px; text-transform: uppercase;'>Plan Selected</p>
                <p style='margin: 5px 0 0; font-size: 18px; font-weight: bold; color: #000;'>$plan</p>
            </div>
            <table style='width: 100%; font-size: 15px; color: #333;'>
                <tr><td style='padding: 10px 0; color: #888; width: 120px;'>Name</td><td style='padding: 10px 0; font-weight: 600;'>$name</td></tr>
                <tr><td style='padding: 10px 0; color: #888;'>Email</td><td style='padding: 10px 0;'><a href='mailto:$email' style='color: #2196F3;'>$email</a></td></tr>
                <tr><td style='padding: 10px 0; color: #888;'>Phone</td><td style='padding: 10px 0;'><a href='tel:$phone' style='color: #2196F3;'>$phone</a></td></tr>
                <tr><td style='padding: 10px 0; color: #888;'>Company</td><td style='padding: 10px 0;'>" . ($company ?: '<span style=\"color:#ccc\">Not provided</span>') . "</td></tr>
                <tr><td style='padding: 10px 0; color: #888; vertical-align: top;'>Message</td><td style='padding: 10px 0;'>" . ($message ? nl2br($message) : '<span style=\"color:#ccc\">No message</span>') . "</td></tr>
            </table>
            <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
            <p style='color: #aaa; font-size: 12px; margin: 0;'>Submitted on " . date('d M Y, h:i A') . "</p>
        </div>
    </div>
</body>
</html>";

$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-type: text/html; charset=UTF-8\r\n";
$headers .= "From: $rubix_name <$rubix_email>\r\n";
$headers .= "Reply-To: $email\r\n";

mail($rubix_email, $subject, $email_body, $headers);

// --- SEND AUTO-REPLY TO CLIENT ---
$reply_subject = "Thank you for your booking - Rubix Technology";

$reply_body = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px;'>
    <div style='max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden;'>
        <div style='background: #000; color: white; padding: 25px 30px;'>
            <h2 style='margin: 0; font-size: 20px;'>Rubix Technology</h2>
        </div>
        <div style='padding: 30px;'>
            <h3 style='color: #333; margin-top: 0;'>Hi $name,</h3>
            <p style='color: #555; font-size: 15px; line-height: 1.6;'>
                Thank you for your interest in our <strong>$plan</strong> plan.
            </p>
            <p style='color: #555; font-size: 15px; line-height: 1.6;'>
                We have received your booking request and our team will contact you within <strong>24 hours</strong> to discuss the next steps.
            </p>
            <div style='background: #f8f8f8; border-radius: 8px; padding: 20px; margin: 20px 0;'>
                <p style='margin: 0 0 5px; color: #888; font-size: 13px;'>YOUR SELECTED PLAN</p>
                <p style='margin: 0; font-size: 18px; font-weight: bold; color: #000;'>$plan</p>
            </div>
            <p style='color: #555; font-size: 15px; line-height: 1.6;'>
                If you have any urgent questions, feel free to reach us at <a href='mailto:info@rubix.com.my' style='color: #2196F3;'>info@rubix.com.my</a>.
            </p>
            <p style='color: #555; font-size: 15px; margin-top: 30px;'>
                Best regards,<br>
                <strong>Rubix Technology Team</strong>
            </p>
            <hr style='border: none; border-top: 1px solid #eee; margin: 25px 0 15px;'>
            <p style='color: #aaa; font-size: 12px; margin: 0; text-align: center;'>Rubix Technology &bull; rubixtechnology.com</p>
        </div>
    </div>
</body>
</html>";

$reply_headers  = "MIME-Version: 1.0\r\n";
$reply_headers .= "Content-type: text/html; charset=UTF-8\r\n";
$reply_headers .= "From: $rubix_name <$rubix_email>\r\n";

mail($email, $reply_subject, $reply_body, $reply_headers);

// --- REDIRECT TO THANK YOU PAGE ---
header('Location: thank-you.html');
exit;
?>
