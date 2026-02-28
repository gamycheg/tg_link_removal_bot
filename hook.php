<?php
// ================ НАСТРОЙКИ ================
$botToken = 'BOT_TOKEN_HERE'; // Токен вашего бота

// Разрешить ли админам отправлять ссылки?
// true - админы МОГУТ отправлять ссылки (их сообщения не удаляются)
// false - админы НЕ МОГУТ отправлять ссылки (их сообщения тоже удаляются)
$allowAdmins = true;

// ================ КОНЕЦ НАСТРОЕК ================

// Получаем входящие данные от Telegram
$content = file_get_contents("php://input");
$update = json_decode($content, true);

// Проверяем, что это сообщение
if (!$update || !isset($update['message'])) {
    exit();
}

$message = $update['message'];
$chatId = $message['chat']['id'];
$messageId = $message['message_id'];
$userId = $message['from']['id'];
$username = $message['from']['username'] ?: $message['from']['first_name'];
$text = $message['text'] ?? '';

// Функция для отправки запросов к Telegram API
function sendTelegramRequest($method, $parameters = []) {
    global $botToken;
    $url = "https://api.telegram.org/bot{$botToken}/{$method}";
    
    $options = [
        'http' => [
            'header' => "Content-Type: application/json\r\n",
            'method' => 'POST',
            'content' => json_encode($parameters)
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    return json_decode($result, true);
}

// Функция для проверки, является ли пользователь админом
function isUserAdmin($chatId, $userId) {
    $result = sendTelegramRequest('getChatAdministrator', [
        'chat_id' => $chatId,
        'user_id' => $userId
    ]);
    
    return $result && $result['ok'] === true;
}

// Функция для проверки наличия ссылок в тексте
function containsLink($text) {
    // Регулярное выражение для поиска ссылок
    $pattern = '/(https?:\/\/[^\s]+)|(www\.[^\s]+)|([a-zA-Z0-9\-]+\.(ru|com|net|org|info|biz|su|рф|click|site|[a-z]{2,})(\/[^\s]*)?)/i';
    
    return preg_match($pattern, $text) === 1;
}

// Основная логика обработки сообщений
if (isset($text) && !empty($text)) {
    // Проверяем, содержит ли сообщение ссылку
    if (containsLink($text)) {
        
        // Проверяем, является ли пользователь админом (если разрешено)
        $isAdmin = false;
        if ($allowAdmins) {
            $isAdmin = isUserAdmin($chatId, $userId);
        }
        
        // Если пользователь не админ или админам не разрешено, удаляем сообщение
        if (!$isAdmin) {
            // Удаляем сообщение
            $deleteResult = sendTelegramRequest('deleteMessage', [
                'chat_id' => $chatId,
                'message_id' => $messageId
            ]);
            
            if ($deleteResult && $deleteResult['ok'] === true) {
                // Отправляем уведомление о удалении
                $mention = $username ? "@{$username}" : "пользователь";
                $notificationText = "{$mention}, отправка любых ссылок в этом канале запрещена. Ваше сообщение было удалено.";
                
                sendTelegramRequest('sendMessage', [
                    'chat_id' => $chatId,
                    'text' => $notificationText,
                    'reply_to_message_id' => $messageId,
                    'parse_mode' => 'HTML'
                ]);
            }
        }
    }
}

// Для отладки можно раскомментировать следующую строку
// file_put_contents('debug.log', print_r($update, true), FILE_APPEND);
?>
