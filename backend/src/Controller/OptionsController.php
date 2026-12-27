<?php
namespace App\Controller;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
final class OptionsController
{
    #[Route('/api/{path}', requirements: ['path'=>'.+'], methods: ['OPTIONS'])]
    public function __invoke(): Response { return new Response('', 204); }
}
