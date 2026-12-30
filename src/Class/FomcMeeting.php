<?php

namespace Wexample\SymfonyRemoteFed\Class;

use DateTimeImmutable;

/**
 * A planned meeting of the FOMC, which sets the American rates.
 */
final readonly class FomcMeeting
{
    /**
     * @param DateTimeImmutable $firstDay  at midnight UTC
     * @param DateTimeImmutable $lastDay   the first one again, for a meeting of a day
     * @param DateTimeImmutable $decidedAt when what it decided is told, UTC
     */
    public function __construct(
        public DateTimeImmutable $firstDay,
        public DateTimeImmutable $lastDay,
        public DateTimeImmutable $decidedAt,
    ) {
    }
}
