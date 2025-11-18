<?php
// ===============================
// XAVFSIZLIK SOZLAMALARI
// ===============================
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Faqat POST so'rovlarni qabul qilish
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Faqat POST so\'rov qabul qilinadi']);
    exit;
}

// ===============================
// SOZLAMALAR
// ===============================
define('ADMIN_EMAIL', 'admin@shams.uz'); // O'zingizning emailingiz
define('TELEGRAM_BOT_TOKEN', '8239525260:AAHrOkYbY2kemM8WvlNIcNbxdjuygjZQz2M');
define('TELEGRAM_CHAT_ID', '8287144760');
define('DATA_FILE', 'registrations.csv'); // Ma'lumotlarni saqlash fayli

// ===============================
// MA'LUMOTLARNI OLISH VA TOZALASH
// ===============================
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$course = isset($_POST['course']) ? trim($_POST['course']) : '';
$additional = isset($_POST['additional']) ? trim($_POST['additional']) : '';

// XSS hujumlaridan himoyalanish
$name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$phone = htmlspecialchars($phone, ENT_QUOTES, 'UTF-8');
$course = htmlspecialchars($course, ENT_QUOTES, 'UTF-8');
$additional = htmlspecialchars($additional, ENT_QUOTES, 'UTF-8');

// ===============================
// VALIDATSIYA
// ===============================
$errors = [];

if (empty($name) || mb_strlen($name) < 3) {
    $errors[] = 'Ism kamida 3 ta belgidan iborat bo\'lishi kerak';
}

if (empty($phone) || mb_strlen($phone) < 9) {
    $errors[] = 'Telefon raqami noto\'g\'ri';
}

if (empty($course)) {
    $errors[] = 'Kursni tanlang';
}

// Agar xatolar bo'lsa, qaytarish
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Validatsiya xatosi',
        'errors' => $errors
    ]);
    exit;
}

// ===============================
// 1. TELEGRAM GA YUBORISH
// ===============================
function sendToTelegram($name, $phone, $course, $additional) {
    $message = "🆕 YANGI RO'YXATDAN O'TISH!\n\n";
    $message .= "👤 Ism: $name\n";
    $message .= "📞 Telefon: $phone\n";
    $message .= "📚 Kurs: $course\n";
    $message .= "💬 Qo'shimcha: " . ($additional ?: "Yo'q") . "\n\n";
    $message .= "⏰ Vaqt: " . date('d.m.Y H:i');
    
    $url = "https://api.telegram.org/bot" . TELEGRAM_BOT_TOKEN . "/sendMessage";
    
    $data = [
        'chat_id' => TELEGRAM_CHAT_ID,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];
    
    $options = [
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/json',
            'content' => json_encode($data),
            'timeout' => 10
        ]
    ];
    
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    
    return $result !== false;
}

// ===============================
// 2. CSV FAYLGA SAQLASH
// ===============================
function saveToCSV($name, $phone, $course, $additional) {
    $file = DATA_FILE;
    $isNewFile = !file_exists($file);
    
    $fp = fopen($file, 'a');
    
    if ($fp === false) {
        return false;
    }
    
    // Agar yangi fayl bo'lsa, sarlavhalar qo'shish
    if ($isNewFile) {
        fputcsv($fp, ['Vaqt', 'Ism', 'Telefon', 'Kurs', 'Qo\'shimcha']);
    }
    
    // Ma'lumotlarni qo'shish
    $data = [
        date('Y-m-d H:i:s'),
        $name,
        $phone,
        $course,
        $additional
    ];
    
    $result = fputcsv($fp, $data);
    fclose($fp);
    
    return $result !== false;
}

// ===============================
// 3. EMAIL YUBORISH
// ===============================
function sendEmail($name, $phone, $course, $additional) {
    $to = ADMIN_EMAIL;
    $subject = "Yangi ro'yxatdan o'tish - SHAMS";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #E31E24, #B91C1C); color: white; padding: 20px; text-align: center; }
            .content { background: #f9f9f9; padding: 20px; }
            .field { margin-bottom: 15px; }
            .label { font-weight: bold; color: #E31E24; }
            .value { margin-top: 5px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>🎓 YANGI RO'YXATDAN O'TISH</h2>
            </div>
            <div class='content'>
                <div class='field'>
                    <div class='label'>👤 Ism:</div>
                    <div class='value'>$name</div>
                </div>
                <div class='field'>
                    <div class='label'>📞 Telefon:</div>
                    <div class='value'>$phone</div>
                </div>
                <div class='field'>
                    <div class='label'>📚 Kurs:</div>
                    <div class='value'>$course</div>
                </div>
                <div class='field'>
                    <div class='label'>💬 Qo'shimcha:</div>
                    <div class='value'>" . ($additional ?: "Yo'q") . "</div>
                </div>
                <div class='field'>
                    <div class='label'>⏰ Vaqt:</div>
                    <div class='value'>" . date('d.m.Y H:i') . "</div>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@shams.uz" . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

// ===============================
// BARCHA USULLARDA YUBORISH
// ===============================
$telegramSuccess = sendToTelegram($name, $phone, $course, $additional);
$csvSuccess = saveToCSV($name, $phone, $course, $additional);
$emailSuccess = sendEmail($name, $phone, $course, $additional);

// ===============================
// NATIJANI QAYTARISH
// ===============================
if ($telegramSuccess || $csvSuccess || $emailSuccess) {
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Ma\'lumotlaringiz muvaffaqiyatli yuborildi!',
        'debug' => [
            'telegram' => $telegramSuccess ? 'OK' : 'FAIL',
            'csv' => $csvSuccess ? 'OK' : 'FAIL',
            'email' => $emailSuccess ? 'OK' : 'FAIL'
        ]
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Yuborishda xatolik yuz berdi. Iltimos qaytadan urinib ko\'ring.',
        'debug' => [
            'telegram' => $telegramSuccess ? 'OK' : 'FAIL',
            'csv' => $csvSuccess ? 'OK' : 'FAIL',
            'email' => $emailSuccess ? 'OK' : 'FAIL'
        ]
    ]);
}
?>