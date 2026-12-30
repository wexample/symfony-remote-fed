<?php

namespace Wexample\SymfonyRemoteFed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemote\Tests\Traits\TestCase\RemoteTestCaseTrait;
use Wexample\SymfonyRemoteFed\Class\FomcMeeting;
use Wexample\SymfonyRemoteFed\DependencyInjection\WexampleSymfonyRemoteFedExtension;
use Wexample\SymfonyRemoteFed\Service\FedClient;

class FedClientTest extends TestCase
{
    use RemoteTestCaseTrait;

    /** @var list<string> */
    private array $asked = [];

    /**
     * The calendar as the site writes it, the year to come last.
     *
     * @param array<int, list<array{string, string}>> $years
     */
    private static function calendar(array $years): string
    {
        $page = '<html><body><p>2026 FOMC Meetings are tentative.</p>';

        foreach ($years as $year => $meetings) {
            $page .= '<div class="panel panel-default"><div class="panel-heading"><h4><a id="42828">'.$year.' FOMC Meetings</a></h4></div>';

            foreach ($meetings as [$month, $days]) {
                $page .= '<div class="fomc-meeting--shaded row fomc-meeting" "><div class="fomc-meeting--shaded fomc-meeting__month col-xs-5"><strong>'.$month.'</strong></div>'
                    ."\n".'<div class="fomc-meeting__date col-xs-4">'.$days.'</div><div class="col-xs-12 fomc-meeting__minutes"><strong>Minutes:</strong></div></div>';
            }

            $page .= '<div class="panel-footer">* Meeting associated with a Summary of Economic Projections.</div></div>';
        }

        return $page.'</body></html>';
    }

    /**
     * @param list<string> $headings
     */
    private static function year(array $headings): string
    {
        return '<html><body>'.implode('', array_map(static fn (string $heading): string => '<div class="panel"><h5 class="panel-heading">'.$heading.'</h5><p>Statement</p></div>', $headings)).'</body></html>';
    }

    /**
     * @param array<string, string> $pages by the name they end with
     */
    private function client(array $pages): FedClient
    {
        return self::build(new MockHttpClient(function (string $method, string $url) use ($pages): MockResponse {
            $this->asked[] = basename($url);

            return isset($pages[basename($url)]) ? new MockResponse($pages[basename($url)]) : new MockResponse('', ['http_code' => 404]);
        }));
    }

    private static function build(HttpClientInterface $httpClient): FedClient
    {
        return new FedClient($httpClient, 'test/1.0', options: new ClientOptions(retries: 1, retryDelay: 0));
    }

    /**
     * @param list<FomcMeeting> $meetings
     *
     * @return list<string>
     */
    private static function told(array $meetings): array
    {
        return array_map(static fn (FomcMeeting $meeting): string => $meeting->firstDay->format('Y-m-d').' '.$meeting->decidedAt->format('Y-m-d H:i'), $meetings);
    }

    public function testItFollowsTheNormOfTheRemotes(): void
    {
        $this->assertRemoteIsNamed(self::build(new MockHttpClient([])));
        $this->assertRemoteChecksOnce(self::build(...));
        $this->assertSame(
            'Meetings planned until 2027-12-08.',
            $this->client(['fomccalendars.htm' => self::calendar([2026 => [['January', '27-28']], 2027 => [['January', '26-27'], ['December', '7-8*']]])])->checkStatus()->message
        );
    }

    public function testTheCalendarSaysWhatIsPlannedAndNothingElse(): void
    {
        $meetings = $this->client(['fomccalendars.htm' => self::calendar([
            2026 => [['January', '27-28'], ['June', '16-17*']],
            2024 => [['Apr/May', '30-1']],
            2025 => [['August', '22 (notation vote)'], ['September', '16-17*']],
            2027 => [['January', '26-27']],
        ])])->getMeetings();

        $this->assertSame(
            ['2024-04-30 2024-05-01 18:00', '2025-09-16 2025-09-17 18:00', '2026-01-27 2026-01-28 19:00', '2026-06-16 2026-06-17 18:00', '2027-01-26 2027-01-27 19:00'],
            self::told($meetings)
        );
        $this->assertSame(['fomccalendars.htm'], $this->asked);
    }

    public function testEachYearBeforeTheCalendarHasItsPage(): void
    {
        $pages = [
            'fomccalendars.htm' => self::calendar([2022 => [['January', '25-26']], 2021 => [['January', '26-27']]]),
            'fomchistorical2020.htm' => self::year([
                'January 28-29 Meeting - 2020', 'March 2 (unscheduled) Meeting - 2020', 'March 17-18 (cancelled) Meeting - 2020', 'March 19 (notation vote) - 2020',
            ]),
            'fomchistorical2019.htm' => self::year(['April/May 30-1 Meeting - 2019', 'October 4 (unscheduled) - 2019']),
        ];

        $this->assertSame(
            ['2019-04-30 2019-05-01 18:00', '2020-01-28 2020-01-29 19:00', '2021-01-26 2021-01-27 19:00', '2022-01-25 2022-01-26 19:00'],
            self::told($this->client($pages)->getMeetings(2019))
        );
        $this->assertSame(['fomccalendars.htm', 'fomchistorical2020.htm', 'fomchistorical2019.htm'], $this->asked);
        $this->assertSame(['2022-01-25 2022-01-26 19:00'], self::told($this->client($pages)->getMeetings(2022)));
    }

    /**
     * @return iterable<string, array{string, int, string}> as written, its year, its first day and its decision
     */
    public static function provideOlderMeetings(): iterable
    {
        yield 'a single day' => ['March 13 Meeting - 2012', 2012, '2012-03-13 2012-03-13 18:15'];
        yield 'two months told in full' => ['July 31-August 1  Meeting - 2012', 2012, '2012-07-31 2012-08-01 18:15'];
        yield 'before a press conference' => ['December 11-12 Meeting - 2012', 2012, '2012-12-11 2012-12-12 17:30'];
        yield 'the last at a quarter past two' => ['January 29-30 Meeting - 2013', 2013, '2013-01-29 2013-01-30 19:15'];
        yield 'the first at two' => ['March 19-20 Meeting - 2013', 2013, '2013-03-19 2013-03-20 18:00'];
    }

    #[DataProvider('provideOlderMeetings')]
    public function testADecisionIsDatedByTheTimeOfItsYears(
        string $written,
        int $year,
        string $expected
    ): void {
        $meetings = $this->client([
            'fomccalendars.htm' => self::calendar([$year + 1 => [['January', '27-28']]]),
            'fomchistorical'.$year.'.htm' => self::year(['January 9 Conference Call - '.$year, $written]),
        ])->getMeetings($year);

        $this->assertSame($expected, self::told($meetings)[0]);
    }

    public function testTwoDaysWrittenApartAreOneMeeting(): void
    {
        $meetings = $this->client([
            'fomccalendars.htm' => self::calendar([2004 => [['January', '27-28']]]),
            'fomchistorical2003.htm' => self::year(['August 12 Meeting - 2003', 'September 15 Meeting - 2003', 'September 16 Meeting - 2003', 'October 28 Meeting - 2003']),
        ])->getMeetings(2003);

        $this->assertSame(
            ['2003-08-12 2003-08-12 18:15', '2003-09-15 2003-09-16 18:15', '2003-10-28 2003-10-28 19:15'],
            array_slice(self::told($meetings), 0, 3)
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideChangedPages(): iterable
    {
        yield 'no year' => ['<html><body><h1>Meeting calendars</h1></body></html>'];
        yield 'a year without a meeting' => [self::calendar([2026 => []])];
        yield 'days that do not read' => [self::calendar([2026 => [['January', 'to be announced']]])];
        yield 'a month that is none' => [self::calendar([2026 => [['Winter', '27-28']]])];
        yield 'an end before its beginning' => [self::calendar([2026 => [['April', '30-1']]])];
    }

    #[DataProvider('provideChangedPages')]
    public function testAPageThatDoesNotReadIsAFailure(string $page): void
    {
        $this->expectException(RemoteException::class);
        $this->expectExceptionMessage('the site changed');
        $this->client(['fomccalendars.htm' => $page])->getMeetings();
    }

    public function testTheExtensionBuildsItFromTheBundlesConfiguration(): void
    {
        $client = $this->buildRemoteService(new WexampleSymfonyRemoteFedExtension(), FedClient::class, ['user_agent' => 'app/2.0', 'options' => ['retries' => 4]]);

        $this->assertEquals(new ClientOptions(timeout: 30, retries: 4, retryDelay: 5), new ReflectionProperty($client, 'options')->getValue($client));
        $this->assertSame(['User-Agent' => 'app/2.0'], new ReflectionProperty($client, 'headers')->getValue($client));
    }
}
