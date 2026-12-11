<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final class ByeController
{
    public function __invoke(string $name): Response
    {
        return new Response(sprintf("Bye %s\n", $name));
    }
}
