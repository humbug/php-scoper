<?php declare(strict_types=1);

$output = implode(
    "\n",
    array_filter(
        array_map(
            trim(...),
            explode(PHP_EOL, file_get_contents(__DIR__ . '/output-unscoped-first')),
        ),
        static fn(string $line) => '' !== $line,
    ),
);

$expectedOutput = <<<'EOF'
Autoload code.
Autoload Scoped code.
5.3.4.0
Guzzle5 loaded.
Done.
EOF;

if ($output !== $expectedOutput) {
    echo 'FAILED!' . PHP_EOL;
    echo 'Expected:' . PHP_EOL;
    echo '–––––––' . PHP_EOL;
    echo $expectedOutput . PHP_EOL;
    echo '–––––––' . PHP_EOL;
    echo 'Actual:' . PHP_EOL;
    echo '–––––––' . PHP_EOL;
    echo $output . PHP_EOL;
    echo '–––––––' . PHP_EOL;

    exit(1);
}

exit(0);
