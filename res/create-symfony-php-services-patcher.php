<?php

declare(strict_types=1);

/*
 * This file is part of the humbug/php-scoper package.
 *
 * Copyright (c) 2017 Théo FIDRY <theo.fidry@gmail.com>,
 *                    Pádraic Brady <padraic.brady@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * Creates a patcher able to prefix the namespace given to `load()` in the
 * Symfony PHP configuration files, e.g. `$services->load('App\\', '../src/')`.
 *
 * @param string|array<string> $fileOrFilesPath
 */
return static function (array|string $fileOrFilesPath): Closure {
    $filesPath = (array) $fileOrFilesPath;

    return static function (string $filePath, string $prefix, string $contents) use ($filesPath): string {
        if (!in_array($filePath, $filesPath, true)) {
            return $contents;
        }

        return (string) preg_replace_callback(
            '/(?<head>->load\(\s*(?:[^;]*?\bnamespace\s*:\s*)??)(?<quote>[\'"])(?<namespace>[^\'"]+?\\\\\\\)\k<quote>/',
            static function (array $matches) use ($prefix): string {
                $quote = $matches['quote'];
                $namespace = $matches['namespace'];
                $escapedPrefix = '"' === $quote
                    ? str_replace('\\', '\\\\', $prefix).'\\\\'
                    : $prefix.'\\';

                if (str_starts_with($namespace, $escapedPrefix)) {
                    return $matches[0];
                }

                return $matches['head'].$quote.$escapedPrefix.$namespace.$quote;
            },
            $contents,
        );
    };
};
