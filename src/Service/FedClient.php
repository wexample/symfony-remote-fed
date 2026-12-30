<?php

namespace Wexample\SymfonyRemoteFed\Service;

use Dom\HTMLDocument;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemote\Class\AbstractHttpRemote;
use Wexample\SymfonyRemoteFed\Class\FomcMeeting;
use Wexample\SymfonyRemoteFed\Helper\MeetingHelper;

/**
 * The calendar of the FOMC, the committee of the Federal Reserve that sets the
 * American rates, read from its site: one page for the last five years and
 * what is planned, one for each year before. No key.
 */
class FedClient extends AbstractHttpRemote
{
    public const string KEY = 'fed';

    public const string DEFAULT_URL = 'https://www.federalreserve.gov/monetarypolicy';

    /** The first year every meeting's decision was told the day it was taken. */
    public const int FIRST_YEAR = 2000;

    private const string CALENDAR = '/fomccalendars.htm';

    private const string YEAR = '/fomchistorical%d.htm';

    public function __construct(
        HttpClientInterface $httpClient,
        string $userAgent,
        private readonly string $url = self::DEFAULT_URL,
        ClientOptions $options = new ClientOptions(timeout: 30, retries: 3, retryDelay: 5),
    ) {
        parent::__construct($httpClient, $options, ['User-Agent' => $userAgent]);
    }

    public function getKey(): string
    {
        return self::KEY;
    }

    public function getLabel(): string
    {
        return 'Federal Reserve (FOMC)';
    }

    protected function probe(): RemoteStatus
    {
        $calendar = $this->readCalendar();

        return RemoteStatus::up(sprintf('Meetings planned until %s.', array_last(array_merge(...$calendar))->lastDay->format('Y-m-d')));
    }

    /**
     * The meetings planned, those to come included: what was called in a hurry
     * — a conference call, a vote by writing — is left aside, no calendar
     * having told it.
     *
     * @param int|null $since from that year on, FIRST_YEAR at the earliest and a request each until five years
     *                        ago; what the calendar holds alone when null
     *
     * @return list<FomcMeeting> by day, oldest first
     *
     * @throws RemoteException
     */
    public function getMeetings(?int $since = null): array
    {
        $byYear = $this->readCalendar();

        if (null !== $since) {
            for ($year = array_key_first($byYear) - 1; $year >= max($since, self::FIRST_YEAR); --$year) {
                $byYear[$year] = $this->readYear($year);
            }

            ksort($byYear);
            $byYear = array_filter($byYear, static fn (int $year): bool => $year >= $since, ARRAY_FILTER_USE_KEY);
        }

        return array_merge(...array_values($byYear));
    }

    /**
     * @return non-empty-array<int, non-empty-list<FomcMeeting>> by year, oldest first
     */
    private function readCalendar(): array
    {
        $byYear = [];

        foreach ($this->ask(self::CALENDAR)->querySelectorAll('.panel') as $panel) {
            if (1 !== preg_match('/^\s*(\d{4}) FOMC Meetings/', (string) $panel->querySelector('.panel-heading')?->textContent, $match)) {
                continue;
            }

            $written = [];

            foreach ($panel->querySelectorAll('.fomc-meeting') as $meeting) {
                $written[] = $meeting->querySelector('.fomc-meeting__month')?->textContent.' '.$meeting->querySelector('.fomc-meeting__date')?->textContent;
            }

            $byYear[(int) $match[1]] = $this->read($written, (int) $match[1]);
        }

        if ([] === $byYear) {
            throw new RemoteException(self::KEY, 'The calendar holds no year of meetings: the site changed.');
        }

        ksort($byYear);

        return $byYear;
    }

    /**
     * @return non-empty-list<FomcMeeting>
     */
    private function readYear(int $year): array
    {
        $written = [];

        foreach ($this->ask(sprintf(self::YEAR, $year))->querySelectorAll('h5') as $heading) {
            $written[] = $heading->textContent;
        }

        return $this->read($written, $year);
    }

    /**
     * @param list<string> $written the days of each, as the page writes them
     *
     * @return non-empty-list<FomcMeeting>
     */
    private function read(
        array $written,
        int $year
    ): array {
        $meetings = [];

        foreach ($written as $one) {
            $meeting = MeetingHelper::read($one, $year);

            if (null === $meeting) {
                continue;
            }

            $last = array_last($meetings);

            // Two days written as a meeting each, in September 2003: one decision, on the second.
            if (null !== $last && $meeting->firstDay == $last->lastDay->modify('+1 day')) {
                array_pop($meetings);
                $meeting = new FomcMeeting($last->firstDay, $meeting->lastDay, $meeting->decidedAt);
            }

            $meetings[] = $meeting;
        }

        return [] === $meetings
            ? throw new RemoteException(self::KEY, sprintf('No meeting was found for %d: the site changed.', $year))
            : $meetings;
    }

    private function ask(string $page): HTMLDocument
    {
        return HTMLDocument::createFromString($this->request('GET', $this->url.$page), LIBXML_NOERROR);
    }
}
