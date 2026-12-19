# Contributing

Thank you for helping. Please write issues, pull requests and documentation in English.

## Before you start

Open an issue first for new features and for changes to the public surface: configuration keys, resolver contracts, events or published views. This package follows the API of [Portos](https://github.com/rslanzi/portos): a change that needs a new or different endpoint starts there.

## Working on a change

1. Install the dependencies with `composer install`. No Hub is needed: the tests use a fake one.
2. Write a failing test, then the code. Use fictitious data only.
3. Every user-facing text goes in both `resources/lang/en` and `resources/lang/it`.
4. Keep the isolation guarantees: the tenant and the user come from the host application, never from the request, and the credential never reaches the browser.
5. Run `composer check`: it must pass with no ignores or skipped tests.
6. Add a line to `CHANGELOG.md` when integrators or their users notice the change.

Commits follow [Conventional Commits](https://www.conventionalcommits.org), for example `fix(widget): keep the draft when the upload fails`. Keep pull requests small and focused.

Contributions are released under the project license, MIT.
