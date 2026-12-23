<?php

namespace App\Repositories;

/** SQL for notification data used by the controllers. */
final class NotificationRepository
{
    public static function recent($channel): array
    {
        return q('SELECT * FROM notifications WHERE channel = ? ORDER BY id DESC LIMIT 10', [$channel])->fetchAll();
    }
}
