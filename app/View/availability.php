<?php
// Helpers for the availability page.

const AV_STEP = 5;

/** "45 min", "5h", "5h 30m", "2d 6h". */
function av_duration(int $seconds): string
{
    $m = max(0, intdiv($seconds, 60));
    if ($m < 60) {
        return $m . ' min';
    }
    $h = intdiv($m, 60);
    $r = $m % 60;
    if ($h < 24) {
        return $h . 'h' . ($r ? ' ' . $r . 'm' : '');
    }
    return intdiv($h, 24) . 'd' . ($h % 24 ? ' ' . ($h % 24) . 'h' : '');
}

/** "2 PM", "2:30 PM". */
function av_time(int $ts): string
{
    return str_replace(':00', '', date('g:i A', $ts));
}

/** "today 6 PM", "tomorrow 9 AM", "Tue 3 Nov, 9 AM". */
function av_when(string $dt): string
{
    $ts  = strtotime($dt);
    $day = date('Y-m-d', $ts);
    if ($day === today()) {
        return 'today ' . av_time($ts);
    }
    if ($day === date('Y-m-d', strtotime('+1 day'))) {
        return 'tomorrow ' . av_time($ts);
    }
    if ($day === date('Y-m-d', strtotime('-1 day'))) {
        return 'yesterday ' . av_time($ts);
    }
    return date(date('Y', $ts) === date('Y') ? 'D j M' : 'D j M Y', $ts) . ', ' . av_time($ts);
}

/** Next full hour from now, as a datetime-local value. */
function av_next_hour(): string
{
    return date('Y-m-d\TH:00', strtotime('+1 hour'));
}
