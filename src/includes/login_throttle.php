<?php
/*
 * Giới hạn số lần đăng nhập sai cho mỗi cặp email và địa chỉ IP.
 * Email không tồn tại cũng được đếm để không lộ email nào đã đăng ký.
 */
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_MINUTES = 15;

/*
 * Số phút còn phải chờ, hoặc 0 nếu được phép đăng nhập.
 */
function login_lock_minutes(mysqli $conn, string $email, string $ipAddress): int
{
    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS Attempts,
            TIMESTAMPDIFF(SECOND, MIN(AttemptedAt), NOW()) AS OldestAge
        FROM login_attempts
        WHERE Email = ?
          AND IpAddress = ?
          AND AttemptedAt > NOW() - INTERVAL " . LOGIN_LOCK_MINUTES . " MINUTE
    ");
    $stmt->bind_param('ss', $email, $ipAddress);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ((int) $row['Attempts'] < LOGIN_MAX_ATTEMPTS) {
        return 0;
    }

    $remainingSeconds = LOGIN_LOCK_MINUTES * 60 - (int) $row['OldestAge'];

    return max(1, (int) ceil($remainingSeconds / 60));
}

function record_failed_login(mysqli $conn, string $email, string $ipAddress): void
{
    // Dọn các lần sai đã hết hạn để bảng không lớn dần
    $conn->query(
        'DELETE FROM login_attempts WHERE AttemptedAt <= NOW() - INTERVAL '
        . LOGIN_LOCK_MINUTES . ' MINUTE'
    );

    $stmt = $conn->prepare('INSERT INTO login_attempts (Email, IpAddress) VALUES (?, ?)');
    $stmt->bind_param('ss', $email, $ipAddress);
    $stmt->execute();
    $stmt->close();
}

function clear_failed_logins(mysqli $conn, string $email, string $ipAddress): void
{
    $stmt = $conn->prepare('DELETE FROM login_attempts WHERE Email = ? AND IpAddress = ?');
    $stmt->bind_param('ss', $email, $ipAddress);
    $stmt->execute();
    $stmt->close();
}
