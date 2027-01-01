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
