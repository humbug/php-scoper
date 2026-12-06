<?php

declare(strict_types=1);

function increment(int &$counter, int $step = 1): void
{
    $counter += $step;
}
