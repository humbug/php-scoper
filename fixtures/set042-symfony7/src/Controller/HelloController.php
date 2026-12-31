<?php

namespace App\Controller;

use App\Greeter\GreeterRegistry;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class HelloController
{
    public function __construct(
        private readonly GreeterRegistry $greeterRegistry,
    ) {
    }

    #[Route('/hello/{name}', name: 'hello', methods: ['GET'])]
    public function __invoke(string $name): Response
    {
        return new Response(implode("\n", $this->greeterRegistry->greetAll($name))."\n");
    }
}
