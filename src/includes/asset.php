<?php
/*
 * Đường dẫn tới file CSS hoặc JavaScript của web, kèm thời điểm sửa file (?v=...).
 * Khi file thay đổi thì đường dẫn đổi theo, nên trình duyệt tải bản mới
 * thay vì dùng bản cũ đã lưu.
 */
function asset_url(string $path): string
{
    return $path . '?v=' . filemtime('/var/www/html' . $path);
}
