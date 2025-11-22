<?php
// FILE: /app/helpers/DateTimeHelper.php

class DateTimeHelper {
    public static function now($timezone = 'UTC') {
        $dt = new DateTime('now', new DateTimeZone($timezone));
        return $dt->format('Y-m-d H:i:s');
    }

    public static function today($timezone = 'UTC') {
        $dt = new DateTime('now', new DateTimeZone($timezone));
        return $dt->format('Y-m-d');
    }

    public static function format($datetime, $format = 'Y-m-d H:i:s', $fromTimezone = 'UTC', $toTimezone = null) {
        if (!$datetime) {
            return '';
        }

        try {
            $dt = new DateTime($datetime, new DateTimeZone($fromTimezone));

            if ($toTimezone) {
                $dt->setTimezone(new DateTimeZone($toTimezone));
            }

            return $dt->format($format);
        } catch (Exception $e) {
            return $datetime;
        }
    }

    public static function toUserTimezone($datetime, $timezone = null) {
        if (!$timezone) {
            $timezone = Session::get('timezone', 'UTC');
        }

        return self::format($datetime, 'Y-m-d H:i:s', 'UTC', $timezone);
    }

    public static function toUTC($datetime, $fromTimezone) {
        return self::format($datetime, 'Y-m-d H:i:s', $fromTimezone, 'UTC');
    }

    public static function formatForDisplay($datetime, $timezone = null) {
        if (!$timezone) {
            $timezone = Session::get('timezone', 'UTC');
        }

        return self::format($datetime, 'M d, Y g:i A', 'UTC', $timezone);
    }

    public static function formatDateForDisplay($date, $timezone = null) {
        if (!$timezone) {
            $timezone = Session::get('timezone', 'UTC');
        }

        return self::format($date, 'M d, Y', 'UTC', $timezone);
    }

    public static function diffInDays($date1, $date2) {
        $dt1 = new DateTime($date1);
        $dt2 = new DateTime($date2);
        $diff = $dt1->diff($dt2);
        return (int) $diff->format('%r%a');
    }

    public static function addDays($datetime, $days) {
        $dt = new DateTime($datetime);
        $dt->modify("+{$days} days");
        return $dt->format('Y-m-d H:i:s');
    }

    public static function addMonths($datetime, $months) {
        $dt = new DateTime($datetime);
        $dt->modify("+{$months} months");
        return $dt->format('Y-m-d H:i:s');
    }

    public static function startOfMonth($datetime = null) {
        $dt = $datetime ? new DateTime($datetime) : new DateTime();
        $dt->modify('first day of this month');
        $dt->setTime(0, 0, 0);
        return $dt->format('Y-m-d H:i:s');
    }

    public static function endOfMonth($datetime = null) {
        $dt = $datetime ? new DateTime($datetime) : new DateTime();
        $dt->modify('last day of this month');
        $dt->setTime(23, 59, 59);
        return $dt->format('Y-m-d H:i:s');
    }

    public static function isOverdue($dueDate) {
        $today = new DateTime();
        $due = new DateTime($dueDate);
        return $today > $due;
    }

    public static function isPast($date) {
        $today = new DateTime();
        $check = new DateTime($date);
        return $check < $today;
    }

    public static function isFuture($date) {
        $today = new DateTime();
        $check = new DateTime($date);
        return $check > $today;
    }

    public static function humanDiff($datetime) {
        $dt = new DateTime($datetime);
        $now = new DateTime();
        $diff = $now->diff($dt);

        if ($diff->y > 0) {
            return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
        }
        if ($diff->m > 0) {
            return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
        }
        if ($diff->d > 0) {
            return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
        }
        if ($diff->h > 0) {
            return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
        }
        if ($diff->i > 0) {
            return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
        }

        return 'just now';
    }
}
