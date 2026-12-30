<?php

namespace Wexample\SymfonyRemoteFed\Helper;

use DateTimeImmutable;
use DateTimeZone;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemoteFed\Class\FomcMeeting;
use Wexample\SymfonyRemoteFed\Service\FedClient;

/**
 * Reads a meeting's days as the Fed's pages write them: `January 27-28`,
 * `Apr/May 30-1`, `July 31-August 1 Meeting - 2012`.
 */
final class MeetingHelper
{
    /** What no calendar said beforehand, and what did not take place. */
    private const string NOT_PLANNED = '/\((?:unscheduled|cancell?ed|notation vote)\)|conference call/i';

    /** A star marks a meeting whose projections are published with it. */
    private const string PLANNED = '~^(?<month>\pL+)(?:/(?<next>\pL+))? (?<first>\d{1,2})(?:-(?:(?<until>\pL+) )?(?<last>\d{1,2}))?\*?(?: Meeting(?: - \d{4})?)?$~';

    /**
     * @return FomcMeeting|null null for one that was not planned
     *
     * @throws RemoteException when it does not read: the site changed
     */
    public static function read(
        string $written,
        int $year
    ): ?FomcMeeting {
        $written = trim((string) preg_replace('/\s+/', ' ', $written));

        if (1 === preg_match(self::NOT_PLANNED, $written)) {
            return null;
        }

        if (1 === preg_match(self::PLANNED, $written, $match, PREG_UNMATCHED_AS_NULL)) {
            $firstDay = self::dayOf($year, $match['month'], $match['first']);
            $lastDay = self::dayOf($year, $match['until'] ?? $match['next'] ?? $match['month'], $match['last'] ?? $match['first']);

            if (null !== $firstDay && null !== $lastDay && $firstDay <= $lastDay) {
                return new FomcMeeting($firstDay, $lastDay, DecisionHelper::momentOf($lastDay));
            }
        }

        throw new RemoteException(FedClient::KEY, sprintf('A meeting of %d reads "%s": the site changed.', $year, $written));
    }

    private static function dayOf(
        int $year,
        string $month,
        string $day
    ): ?DateTimeImmutable {
        return DateTimeImmutable::createFromFormat('!Y M j', $year.' '.$month.' '.$day, new DateTimeZone('UTC')) ?: null;
    }
}
