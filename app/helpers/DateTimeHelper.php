<?php
// FILE: /app/helpers/DateTimeHelper.php
// DATETIME columns are UTC and are converted to the tenant's timezone for display.
// DATE columns (due dates, lease terms) are calendar dates and are never shifted.

class DateTimeHelper
{
    public static function nowUtc()
    {
        return gmdate('Y-m-d H:i:s');
    }

    // "Today" in the tenant's timezone, used for business dates such as due dates.
    public static function today($timezone = null)
    {
        $dt = new DateTime('now', new DateTimeZone($timezone ?: Auth::timezone()));
        return $dt->format('Y-m-d');
    }

    public static function toLocal($utcDatetime, $format = 'M j, Y g:i A', $timezone = null)
    {
        if (!$utcDatetime) {
            return '';
        }
        try {
            $dt = new DateTime($utcDatetime, new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone($timezone ?: Auth::timezone()));
            return $dt->format($format);
        } catch (Exception $e) {
            return (string) $utcDatetime;
        }
    }

    public static function formatDate($date, $format = 'M j, Y')
    {
        if (!$date) {
            return '';
        }
        $dt = DateTime::createFromFormat('!Y-m-d', substr($date, 0, 10));
        return $dt ? $dt->format($format) : (string) $date;
    }

    public static function addMonths($date, $months)
    {
        // Clamp to month end so Jan 31 + 1 month = Feb 28/29, not Mar 3.
        $dt = DateTime::createFromFormat('!Y-m-d', $date);
        $day = (int) $dt->format('d');
        $dt->modify('first day of this month')->modify(($months >= 0 ? '+' : '') . $months . ' months');
        $dt->setDate((int) $dt->format('Y'), (int) $dt->format('m'), min($day, (int) $dt->format('t')));
        return $dt->format('Y-m-d');
    }

    public static function addDays($date, $days)
    {
        $dt = DateTime::createFromFormat('!Y-m-d', $date);
        $dt->modify(($days >= 0 ? '+' : '') . (int) $days . ' days');
        return $dt->format('Y-m-d');
    }

    public static function daysBetween($from, $to)
    {
        $a = DateTime::createFromFormat('!Y-m-d', substr($from, 0, 10));
        $b = DateTime::createFromFormat('!Y-m-d', substr($to, 0, 10));
        return (int) $a->diff($b)->format('%r%a');
    }

    public static function startOfMonth($date)
    {
        return substr($date, 0, 8) . '01';
    }

    public static function endOfMonth($date)
    {
        $dt = DateTime::createFromFormat('!Y-m-d', self::startOfMonth($date));
        return $dt->format('Y-m-t');
    }

    public static function humanDiff($utcDatetime)
    {
        $seconds = time() - strtotime($utcDatetime . ' UTC');
        if ($seconds < 60) {
            return 'just now';
        }
        $units = array(86400 * 365 => 'year', 86400 * 30 => 'month', 86400 => 'day', 3600 => 'hour', 60 => 'minute');
        foreach ($units as $secs => $name) {
            if ($seconds >= $secs) {
                $n = (int) floor($seconds / $secs);
                return $n . ' ' . $name . ($n > 1 ? 's' : '') . ' ago';
            }
        }
        return 'just now';
    }
}
