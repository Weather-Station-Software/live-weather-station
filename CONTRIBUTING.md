# Contributing

Thanks for helping. Bugs and ideas go in [issues](https://github.com/Weather-Station-Software/live-weather-station/issues); small fixes can come as a PR directly.

## Changelog, new version and convention

Please do NOT touch `changelog.txt` or the version numbers. You can draft changelog lines in the description of your PR, in the format of `changelog.txt`, but do not assume the next version number.

Proposed PRs are systematically merged into a PR named after the next version (for example `release/4.0.0`, titled `release: 4.0.0`), which stays a draft until everything for that version is ready. When it is, it is merged, the version is tagged and the tag creates a draft GitHub release. Publishing that release deploys the plugin to wordpress.org.

## Tests

The tests run on the WordPress test suite, locally (there is no paid CI). You need a WordPress install to borrow core files from and an empty MySQL database the suite can wipe; both are set in `tests/wp-tests-config.php` and can be overridden with environment variables (`LWS_WP_CORE_DIR`, `LWS_TESTS_DB_NAME`, `LWS_TESTS_DB_USER`, `LWS_TESTS_DB_PASSWORD`, `LWS_TESTS_DB_HOST`).

```
composer install
composer test
composer test:multisite
```

`composer test:multisite` runs the same suite on a network (WordPress multisite), plus the tests of `tests/integration/MultisiteTest.php`: what a site administrator may reach, and what is left to the network administrator. Run both before a release.

`tests/unit/CalculationsTest.php` pins every calculation to what 3.8.13 returned (`tests/fixtures/calculations-3.8.13.json`, recorded by `tests/tools/make-golden-calculations.php`). When a formula is fixed on purpose, list it in `INTENDED_CHANGES` with the reason.

No test calls a real weather service: their answers are recorded once in `tests/fixtures/http/` and replayed (`tests/HttpFixtures.php`); a request without a recording makes the test fail. To record again, create `tests/record.ini` (ignored by git) with `LWS_RECORD=1` and the keys of the services, for example `LWS_OWM_KEY=…`, then run the tests. Keys are removed from the recorded file names; check the recorded bodies before committing them.
