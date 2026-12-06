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

namespace Humbug\PhpScoper\PhpParser;

use Humbug\PhpScoper\Scoper\PhpScoper;
use PhpParser\Error as PhpParserError;
use PhpParser\Node\Scalar\String_;
use Psr\Log\LoggerInterface;
use function sprintf;
use function substr;

/**
 * @private
 */
final readonly class StringNodePrefixer
{
    public function __construct(
        private PhpScoper $scoper,
        private LoggerInterface $logger,
        private ?string $filePath,
    ) {
    }

    /**
     * @param string $source What the string is, e.g. "nowdoc", to tell the user
     *                       which code was left unscoped.
     */
    public function prefixStringValue(String_ $node, string $source): void
    {
        try {
            $lastChar = substr($node->value, -1);

            $newValue = $this->scoper->scopePhp($node->value);

            if ("\n" !== $lastChar) {
                $newValue = substr($newValue, 0, -1);
            }

            $node->value = $newValue;
        } catch (PhpParserError $error) {
            $this->warnOfUnparsableCode(
                $source,
                $node->getStartLine(),
                $error,
            );
        }
    }

    private function warnOfUnparsableCode(string $source, int $line, PhpParserError $error): void
    {
        $location = null === $this->filePath
            ? sprintf('line %d', $line)
            : sprintf('%s:%d', $this->filePath, $line);

        // The raw message omits the line, which counts from the start of the
        // string rather than of the file.
        $this->logger->warning(
            sprintf(
                'The PHP code of the %s (%s) could not be parsed and is left unscoped: %s.',
                $source,
                $location,
                $error->getRawMessage(),
            ),
            [
                'file' => $this->filePath,
                'line' => $line,
            ],
        );
    }
}
