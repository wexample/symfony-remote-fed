<?php

namespace Wexample\SymfonyRemoteFed\Helper;

use DateTimeImmutable;
use DateTimeZone;

/**
 * At what time of its last day a meeting's decision is told: its pages say the
 * day alone.
 */
final class DecisionHelper
{
    private const string ZONE = 'America/New_York';

    /** The time told by day, from that day on. */
    private const array TIMES = ['2013-03-20' => '14:00', '0000-00-00' => '14:15'];

    /** The first press conferences came at 14:15, the decision before them. */
    private const array BEFORE_A_PRESS_CONFERENCE = [
        '2011-04-27', '2011-06-22', '2011-11-02',
        '2012-01-25', '2012-04-25', '2012-06-20', '2012-09-13', '2012-12-12',
    ];

    /**
     * @return DateTimeImmutable in UTC
     */
    public static function momentOf(DateTimeImmutable $lastDay): DateTimeImmutable
    {
        $date = $lastDay->format('Y-m-d');
        $time = in_array($date, self::BEFORE_A_PRESS_CONFERENCE, true)
            ? '12:30'
            : self::TIMES[array_find_key(self::TIMES, static fn (string $time, string $since): bool => $date >= $since)];

        return new DateTimeImmutable($date.' '.$time, new DateTimeZone(self::ZONE))->setTimezone(new DateTimeZone('UTC'));
    }
}
