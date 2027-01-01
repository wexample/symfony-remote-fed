# symfony-remote-fed

Version: 2.0.0

The Federal Reserve's calendar as a symfony-remote: the meetings of its monetary policy committee, past and to come, each with the moment its decision is told

## Table of Contents

- [Installation](#installation)
- [Introduction](#introduction)

## Installation

```php
// config/bundles.php
Wexample\SymfonyRemote\WexampleSymfonyRemoteBundle::class => ['all' => true],
Wexample\SymfonyRemoteFed\WexampleSymfonyRemoteFedBundle::class => ['all' => true],
```

No key, and nothing to configure:

```yaml
# config/packages/wexample_symfony_remote_fed.yaml — every value optional
wexample_symfony_remote_fed:
  user_agent: 'my-app/1.0'
  options: { timeout: 30, retries: 3, retry_delay: 5 }    # php-api ClientOptions, in seconds
```

`symfony-remote-fed` reads the calendar of the FOMC, the committee of the Federal Reserve that sets the American rates: eight meetings a year, past since 2000 and planned until the end of next year, each with the moment its decision is told.

`FedClient` is a `symfony-remote`: `remote:status` says until when the meetings are planned.
