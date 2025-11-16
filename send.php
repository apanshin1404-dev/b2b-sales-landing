<?php
header('Content-Type: application/json');
date_default_timezone_set('Europe/Moscow');

// Конфигурация
$ADMIN_EMAIL = "apanshin1404@gmail.com";
$ADMIN_NAME = "Алексей Паньшин";
$FROM_EMAIL = "noreply@yourdomain.ru";
$FROM_NAME = "Лендинг B2B Sales";

// reCAPTCHA v3
$RECAPTCHA_SECRET = "6LeIxAcZAAAAAJcZVRqyHh87NZ45678xyz";
$RECAPTCHA_THRESHOLD = 0.5;

// Создание лога
function logLead($data) {
  $logFile = "leads.csv";
  $fp = fopen($logFile, 'a');
  fputcsv($fp, $data, ';');
  fclose($fp);
}

// Отправка email
function sendEmail($to, $subject, $message, $fromEmail, $fromName) {
  $headers = "MIME-Version: 1.0\r\n";
  $headers .= "Content-type: text/html; charset=utf-8\r\n";
  $headers .= "From: {$fromName} <{$fromEmail}>\r\n";
  $headers .= "Reply-To: {$fromEmail}\r\n";
  $headers .= "X-Mailer: PHP/" . phpversion();
  
  return mail($to, $subject, $message, $headers);
}

// Валидация
function validateInput($data) {
  $errors = [];
  if (empty($data['name'])) $errors[] = "Имя обязательно";
  if (empty($data['phone']) || !preg_match('/^\+7\d{10}$/', $data['phone'])) $errors[] = "Телефон в формате +7XXXXXXXXXX";
  if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = "Неверный email";
  if (empty($data['role'])) $errors[] = "Укажите должность";
  return $errors;
}

// main
try {
  // Проверка reCAPTCHA
  if (isset($_POST['recaptcha_token'])) {
    $recaptcha = file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . $RECAPTCHA_SECRET . '&response=' . $_POST['recaptcha_token']);
    $recaptcha = json_decode($recaptcha);
    if ($recaptcha->success && $recaptcha->score < $RECAPTCHA_THRESHOLD) {
      throw new Exception("Проверка reCAPTCHA не пройдена. Score: " . $recaptcha->score);
    }
  }

  // Сбор данных
  $data = [
    'timestamp' => date('d.m.Y H:i:s (МСК)'),
    'ip' => $_SERVER['REMOTE_ADDR'],
    'utm_source' => $_POST['utm_source'] ?? 'organic',
    'utm_medium' => $_POST['utm_medium'] ?? '',
    'utm_campaign' => $_POST['utm_campaign'] ?? '',
    'name' => htmlspecialchars(trim($_POST['name'] ?? '')),
    'phone' => htmlspecialchars(trim($_POST['phone'] ?? '')),
    'email' => htmlspecialchars(trim($_POST['email'] ?? '')),
    'role' => htmlspecialchars(trim($_POST['role'] ?? '')),
    'company' => htmlspecialchars(trim($_POST['company'] ?? '')),
    'revenue' => htmlspecialchars(trim($_POST['revenue'] ?? '')),
    'problem' => htmlspecialchars(trim($_POST['problem'] ?? '')),
    'selected_product' => htmlspecialchars(trim($_POST['selected_product'] ?? '')),
    'lead_type' => $_POST['lead_type'] ?? 'consultation'
  ];

  // Валидация
  $errors = validateInput($data);
  if (!empty($errors)) {
    throw new Exception(implode(", ", $errors));
  }

  // Формирование письма админу
  $subject = "🎯 НОВЫЙ ЛИД: {$data['name']} - {$data['role']}";
  
  $message = "
  <html>
  <head><title>Новая заявка с лендинга</title></head>
  <body style='font-family: Arial, sans-serif; font-size: 14px;'>
  <div style='background: #dc3545; color: white; padding: 20px; text-align: center;'>
    <h2>🎯 НОВЫЙ ЛИД С ЛЕНДИНГА</h2>
  </div>
  <div style='padding: 20px;'>
  <table border='0' cellpadding='5' cellspacing='0' width='100%'>
  <tr style='background: #f8f9fa;'><td colspan='2'><h3>📊 ИСТОЧНИК И ВРЕМЯ</h3></td></tr>
  <tr><td width='200'><b>Дата/Время:</b></td><td>{$data['timestamp']}</td></tr>
  <tr><td><b>IP адрес:</b></td><td>{$data['ip']}</td></tr>
  <tr><td><b>UTM Source:</b></td><td>{$data['utm_source']}</td></tr>
  <tr><td><b>UTM Medium:</b></td><td>{$data['utm_medium']}</td></tr>
  <tr><td><b>UTM Campaign:</b></td><td>{$data['utm_campaign']}</td></tr>
  <tr><td><b>Тип заявки:</b></td><td>{$data['lead_type']}</td></tr>
  
  <tr style='background: #e3f2fd;'><td colspan='2'><h3>👤 КОНТАКТ</h3></td></tr>
  <tr><td><b>Имя:</b></td><td>{$data['name']}</td></tr>
  <tr><td><b>Телефон:</b></td><td><a href='tel:".preg_replace('/\D+/', '', $data['phone'])."'>{$data['phone']}</a></td></tr>
  <tr><td><b>Email:</b></td><td><a href='mailto:{$data['email']}'>{$data['email']}</a></td></tr>
  <tr><td><b>Должность:</b></td><td>{$data['role']}</td></tr>
  <tr><td><b>Компания:</b></td><td>{$data['company']}</td></tr>
  <tr><td><b>Оборот:</b></td><td>{$data['revenue']}</td></tr>
  
  <tr style='background: #fff3e0;'><td colspan='2'><h3>💼 ИНТЕРЕС</h3></td></tr>
  <tr><td><b>Продукт:</b></td><td>{$data['selected_product']}</td></tr>
  <tr><td><b>Проблема:</b></td><td>{$data['problem']}</td></tr>
  </table>
  
  <div style='margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;'>
    <h4>⚡ БЫСТРЫЕ ДЕЙСТВИЯ:</h4>
    <p>
      <a href='tel:".preg_replace('/\D+/', '', $data['phone'])."' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>📞 Позвонить</a>
      <a href='https://wa.me/7".preg_replace('/\D+/', '', $data['phone'])."' style='background: #25D366; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>📱 WhatsApp</a>
      <a href='mailto:{$data['email']}' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>✉️ Email</a>
    </p>
  </div>
  
  <div style='margin-top: 20px; font-size: 12px; color: #666;'>
    <p><b>Напоминание:</b> Ответить в течение <span style='color: red; font-weight: bold;'>2 часов</span> для максимальной конверсии!</p>
  </div>
  </div>
  </body>
  </html>
  ";

  // Логирование
  logLead([
    $data['timestamp'],
    $data['name'],
    $data['phone'],
    $data['email'],
    $data['role'],
    $data['company'],
    $data['revenue'],
    $data['selected_product'],
    $data['problem'],
    $data['utm_source']
  ]);

  // Отправка админу
  $adminSent = sendEmail($ADMIN_EMAIL, $subject, $message, $FROM_EMAIL, $FROM_NAME);
  
  if (!$adminSent) {
    throw new Exception("Ошибка отправки email администратору");
  }

  // Автоответ клиенту (только для consultation)
  if ($data['lead_type'] === 'consultation') {
    $clientSubject = "Ваша заявка получена — Алексей Паньшин";
    $clientMessage = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
    <p>Здравствуйте, {$data['name']}!</p>
    <p>✅ Ваша заявка на консультацию по развитию отдела продаж получена.</p>
    <p><b>📞 Я свяжусь с вами в течение 24 часов.</b></p>
    <p>⏰ Рабочие часы: Пн-Пт, 9:00-19:00 МСК</p>
    <p>Пока ждете, посмотрите наш кейс: <a href='https://yourdomain.ru/case-steel.pdf'>Скачать PDF</a></p>
    <p>С уважением,<br>Алексей Паньшин<br>CCO, эксперт по B2B-продажам</p>
    </body>
    </html>
    ";
    
    sendEmail($data['email'], $clientSubject, $clientMessage, $FROM_EMAIL, $FROM_NAME);
  }

  echo json_encode(['status' => 'success', 'message' => 'Заявка отправлена']);

} catch (Exception $e) {
  http_response_code(400);
  echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>