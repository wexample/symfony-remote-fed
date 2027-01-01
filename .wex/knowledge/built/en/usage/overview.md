## The meetings

```php
$meetings = $fed->getMeetings();       // the last five years and what is planned: one request
$meetings = $fed->getMeetings(2000);   // since 2000: one more request for each year before those

foreach ($meetings as $meeting) {
    $meeting->firstDay;                // 2026-01-27
    $meeting->lastDay;                 // 2026-01-28
    $meeting->decidedAt;               // 2026-01-28 19:00 UTC: when the decision is told
}
```

By day, oldest first. Planned meetings alone: a conference call, a vote by writing, a meeting called in a hurry or cancelled is left aside, no calendar having told it beforehand. Nothing before 2000: until then, a decision was told on the day only when it changed something.

What is planned may move: the Fed confirms each meeting at the one before. An application that keeps the dates reads them again now and then, and takes the last ones told.

## When a decision is told

The pages give the days, not the time; `DecisionHelper` adds it. On the last day, in New York: at 14:00 since 20 March 2013, at 14:15 before, and at 12:30 on the eight days of 2011 and 2012 that had a press conference.

## When the site changes

A year without a meeting, days that do not read: a `RemoteException` says what was found. A calendar is never returned with a hole in it.
