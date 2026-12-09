## Contributing

1. [Commands](#commands)
1. [Tests](#tests)
    1. [Specs](#specs)
    1. [End-to-end tests](#end-to-end-tests)
    1. [Mutation testing](#mutation-testing)

For an overview of how PHP-Scoper works, refer to the
[Architecture][architecture] documentation.


### Commands

The most common commands, such as fixing the coding style or running the tests,
are registered in the project `Makefile`.

```bash
# Print the list of available commands
make
# or
make help
```

Install the dependencies with `make vendor` rather than `composer install`, as
it first sets `COMPOSER_ROOT_VERSION` from `.composer-root-version`. This file
is kept up to date by the `composer-root-version-checker` sub-project
(`make composer_root_version_update`). Alternatively, [direnv] loads the
`.envrc` file, which includes `COMPOSER_ROOT_VERSION`.

The development tools (PHPStan, Rector and PHP-CS-Fixer) are installed in
isolation under `vendor-bin/` with
[bamarni/composer-bin-plugin][composer-bin-plugin].

To run a single PHPUnit test:

```bash
bin/phpunit tests/Path/To/SomeTest.php
bin/phpunit --filter=test_name
```

To run only the [specs](#specs) and the tests of the specs framework:

```bash
bin/phpunit --group=specs
```


### Tests

#### Specs

The project has unit tests. However, PHP-Scoper is tightly coupled to
[PHP-Parser][php-parser], and the behaviour of the
[node visitors][node-visitors] depends largely on how they are combined. For
this reason, the scoping of PHP files is covered by an extensive integration
test suite: [PhpScoperSpecTest][PhpScoperSpecTest], in particular
`test_can_scope_valid_files()`. This test collects the specification files
from `_specs` or, if that directory is empty, from `specs`. A specification file
returns an array with a `meta` entry and the list of specifications, for
example:

```php
<?php

declare(strict_types=1);

use Humbug\PhpScoper\SpecFramework\Config\Meta;
use Humbug\PhpScoper\SpecFramework\Config\SpecWithConfig;

return [
    // Default configuration for every specification of this file. Only the
    // title is required: it identifies what the file covers. Refer to Meta for
    // the other settings and their default values, e.g. `prefix: 'Humbug'`.
    'meta' => new Meta(
        title: 'Class declaration',
    ),

    // A specification that uses the configuration of "meta" is a string, keyed
    // by its description. The `----` delimiter separates the original PHP code
    // (first part) from the expected scoped code (second part).
    'Declaration in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        class Foo {}
        ----
        <?php

        namespace Humbug\Acme;

        class Foo
        {
        }

        PHP,

    // A specification can override any setting of "meta" except the title.
    'Declaration in the global namespace with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}
            ----
            <?php

            namespace Humbug;

            class Foo
            {
            }
            \class_alias('Humbug\Foo', 'Foo', \false);

            PHP,
    ),
];
```

A few more rules apply:

- To check that scoping fails, leave the part after the `----` delimiter empty.
- `minPhpVersion` and `maxPhpVersion` skip a specification when the PHP version
  is outside that range. They take a version ID like `PHP_VERSION_ID`, e.g.
  `80_100` for PHP 8.1.
- `phpVersionUsed` parses and prints the code for that PHP version instead of
  the one running the tests. The `minPhpVersion` and `maxPhpVersion` checks
  then compare against it as well.
- `preserveFormatting` prints the scoped code keeping the original formatting.
  It is enabled by default, like the [`preserve-formatting`][preserve-formatting]
  setting.
- `expectedRecordedFunctionSignatures` lists the signatures recorded for the
  [function aliases][function-aliases] of functions with by-reference
  parameters. Each one is written like the declaration its alias copies, e.g.
  `'function foo(&$counter)'` or `'function &Acme\bar($a = 10, &$b = null)'`.
  Like `expectedRecordedClasses` and `expectedRecordedFunctions`, it defaults
  to none.

As the number of specification files is large, debugging them can be tedious.
Two measures help with this:

- On failure, the error message is comprehensive: it includes the
  specification title, the configuration used, the input file content, the
  expected result and the diff.
- To debug a single file or a small set of files, move the specification files
  from `specs` to `_specs`, as `specs` is only used when `_specs` is empty.
  Remember to move them back afterwards: the CI ensures `_specs` is empty.


#### End-to-end tests

Scoping is a delicate process with many autoloading concerns, which is why
end-to-end tests are required. They are configured in the `Makefile`. The
fixtures are usually declared under `fixtures/setX` and the results written to
`build/setX`. Most of them build a scoped PHAR with [Box][box] and compare its
output with the fixture `expected-output` file. Refer to the `e2e` and `e2e_*`
commands in the `Makefile` for more details.

A new end-to-end test must be registered in:

- `.makefile/e2e.file`, which declares the `e2e_XXX` rule;
- the `e2e` rule of the `Makefile`;
- the GitHub Actions workflow `.github/workflows/e2e-tests.yaml`.

The tests under `tests/AutoReview` check that these remain in sync.


#### Mutation testing

[Infection][infection] checks that the tests catch changes in the code. It
needs a coverage driver. The CI uses [Xdebug][xdebug], and the `make` commands
below enable its coverage mode.

On pull requests, the CI runs Infection only on the lines the pull request adds
or changes. It fails if a test covers one of these lines but no test fails
when Infection changes it. Run the same check locally with:

```bash
make infection
```

Locally, Infection compares your changes with the default branch of the
`origin` remote.

The project has no Infection baseline: every escaped mutant on a changed line
fails the check. Infection lists them in its output, in
`build/infection/infection.html`, and, on pull requests, as annotations on the
changed lines. For each escaped mutant, either:

- Add or improve a test so that it fails with the mutation.
- If the mutation is a false positive or not worth testing, ignore it with an
  `@infection-ignore` comment that names the mutator and explains why.

A false positive is a mutation that does not change the behaviour, for example
removing an early return that only skips work. A mutation is not worth testing
when the change it makes does not matter to users, for example a different
error message wording. Write the explanation on the line above the annotation:

```php
// False positive: the early return only skips parsing files that cannot
// contain the symbol, the result is the same without it.
// @infection-ignore ReturnRemoval
if (!str_contains($contents, 'Symfony')) {
    return $contents;
}
```

The annotation applies to the statement or expression right below it and to
everything inside it. To ignore several mutators, separate their names with
commas. Name the mutators rather than using `@infection-ignore-all`, so that
the other mutations are still checked.

Infection skips the mutants that only the [specs](#specs) cover:
[PhpScoperSpecTest] takes longer to run than the `timeout` set in
`infection.json5`. A skipped mutant does not fail the check, but no test
checked it either. Check that a specification fails with the mutation, then
ignore it with an `@infection-ignore` comment that refers to this section.

Infection does not run the tests of the `integration` group: they are marked
with `#[CoversNothing]`, so they cannot kill a mutant. A test that covers
nothing must be in this group, and a test in this group must cover nothing.
`tests/AutoReview/TestGroupsTest.php` checks this.

To run Infection on the whole source code, use `make infection_all`. This takes
much longer.


<br />
<hr />

« [Back to Table of Contents](README.md#table-of-contents) »


[architecture]: docs/architecture.md#architecture
[box]: https://github.com/humbug/box
[composer-bin-plugin]: https://github.com/bamarni/composer-bin-plugin
[direnv]: https://direnv.net/
[infection]: https://infection.github.io/
[xdebug]: https://xdebug.org/
[node-visitors]: https://github.com/humbug/php-scoper/tree/main/src/PhpParser/NodeVisitor
[php-parser]: https://github.com/nikic/PHP-Parser
[PhpScoperSpecTest]: tests/Scoper/PhpScoperSpecTest.php
[function-aliases]: docs/further-reading.md#function-aliases
[preserve-formatting]: docs/configuration.md#preserve-formatting
