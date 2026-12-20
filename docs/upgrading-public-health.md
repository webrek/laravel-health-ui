# Public health responses and authorized diagnostics

The public `/health` JSON response now contains only `status` and `healthy`; HTTP status remains 200 or 503. The public HTML page shows overall status. Check names, exception messages, paths, metadata and timing are diagnostics and are excluded from both public formats.

Operators can request `/health?details=1`. Define a Laravel Gate named `viewHealthDetails` (or configure `health-ui.details_gate`) and include the middleware needed to resolve the intended user. An undefined Gate, anonymous caller or denied user receives 403. Authorization runs before the checks. For example, register this ability in an application service provider:

```php
Gate::define('viewHealthDetails', fn (User $user) => $user->can('view-infrastructure'));
```

Use your application's existing authentication; do not grant this ability merely because a request supplies `details=1`. A Gate can accept the request as its second argument for a separately authenticated monitoring integration. If the whole endpoint is internal, the existing `middleware` setting still applies to both response formats.

Monitors using only HTTP status or `healthy` continue working. Consumers reading `checks` must opt in to the authorized URL. `HealthChecker::run()`, `HealthReport::toArray()` and the CLI retain the detailed programmatic format. Public templates receive a report with no diagnostic rows, so previously published views cannot accidentally expose them. A custom Blade view should also honor `$showDetails` before rendering its check table.

New installs cache checks for five seconds to bound work from ordinary polling. Existing published config values remain authoritative; `HEALTH_UI_CACHE_TTL=0` explicitly disables caching. Consider polling frequency, required failure-detection latency and route throttling in your deployment. Even authorized reports should not be forwarded to public logs or dashboards when exception messages contain application details.
