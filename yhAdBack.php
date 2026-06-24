<?php
// ========== 数据库配置（请修改为你的实际信息，这里为了方便直接写死在代码中，建议各位用自己的方式存储） ==========
define('DB_HOST', '***');
define('DB_PORT', '***');
define('DB_NAME', '***');
define('DB_USER', '***');
define('DB_PASSWORD', '***');
define('TABLE_NAME', 'yh_ad_back_log');   // 自定义表名，按需求自己修改即可，推荐yh_ad_back_log
// ========================================================

// 设置响应头，方便返回查看
header('Content-Type: application/json; charset=utf-8');

try {
    // 获取原始请求体
    $rawInput = file_get_contents('php://input');
    if (empty($rawInput)) {
        throw new Exception('请求体为空');
    }

    // 解析JSON
    $data = json_decode($rawInput, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('JSON解析失败: ' . json_last_error_msg());
    }

    // 验证必要字段（可根据需要调整，如果后期云湖有加其他字段可以再加上）
    $requiredFields = ['userId', 'playStartTs', 'playEndTs', 'duration', 'transId', 'eventTime'];
    foreach ($requiredFields as $field) {
        if (!isset($data[$field])) {
            throw new Exception("缺少必要字段: {$field}");
        }
    }

    // 连接数据库~
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // 创建表（如果不存在awa）
    $createTableSQL = "CREATE TABLE IF NOT EXISTS `" . TABLE_NAME . "` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `userId` VARCHAR(191) NOT NULL,
        `playStartTs` BIGINT NOT NULL,
        `playEndTs` BIGINT NOT NULL,
        `duration` INT NOT NULL,
        `transId` VARCHAR(191) NOT NULL,
        `eventTime` BIGINT NOT NULL,
        `raw_data` TEXT COMMENT '原始推送JSON，用于溯源',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_userId` (`userId`),
        INDEX `idx_transId` (`transId`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($createTableSQL);

    // 准备插入数据
    $insertSQL = "INSERT INTO `" . TABLE_NAME . "` 
        (`userId`, `playStartTs`, `playEndTs`, `duration`, `transId`, `eventTime`, `raw_data`) 
        VALUES 
        (:userId, :playStartTs, :playEndTs, :duration, :transId, :eventTime, :raw_data)";

    $stmt = $pdo->prepare($insertSQL);
    $result = $stmt->execute([
        ':userId'      => $data['userId'],
        ':playStartTs' => $data['playStartTs'],
        ':playEndTs'   => $data['playEndTs'],
        ':duration'    => $data['duration'],
        ':transId'     => $data['transId'],
        ':eventTime'   => $data['eventTime'],
        ':raw_data'    => $rawInput,  // 保存原始JSON，方便溯源，这样有新字段也不用担心丢失记录数据
    ]);

    if ($result) {
        $insertId = $pdo->lastInsertId();
        echo json_encode([
            'status'  => 'success',
            'message' => '数据存储成功',
        ], JSON_UNESCAPED_UNICODE);
    } else {
        throw new Exception('数据插入失败');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => '服务不可用',
    ], JSON_UNESCAPED_UNICODE);
}
?>