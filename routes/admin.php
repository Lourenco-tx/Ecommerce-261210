<?php

declare(strict_types=1);

use Ecommerce\Ecommerce\Page;
use Ecommerce\Ecommerce\UserRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Twig\Environment;

return function (App $app) {

    // Dashboard Administrativo (Protegido)
    $app->get('/admin[/]', function (Request $request, Response $response) {
        if (empty($_SESSION['admin'])) {
            return $response
                ->withHeader('Location', './admin/login')
                ->withStatus(302);
        }

        /** @var Environment $twig */
        $twig = $request->getAttribute('twig');
        /** @var UserRepository $repo */
        $repo = $request->getAttribute('userRepo');
        $page = new Page($twig);

        $adminDb = $repo->findByEmail($_SESSION['admin']['email']) ?? $_SESSION['admin'];

        $html = $page->render('admin/index.html', [
            'admin' => $adminDb,
        ]);

        $response->getBody()->write($html);
        return $response;
    });
    

    // Tela de Login Admin
    $app->get('/admin/login', function (Request $request, Response $response) {
        if (!empty($_SESSION['admin'])) {
            return $response
                ->withHeader('Location', '../admin')
                ->withStatus(302);
        }

        /** @var Environment $twig */
        $twig = $request->getAttribute('twig');
        $page = new Page($twig);

        $response->getBody()->write($page->render('admin/login.html'));
        return $response;
    });

    // Processar Login Admin
    $app->post('/admin/login', function (Request $request, Response $response) {
        /** @var Environment $twig */
        $twig = $request->getAttribute('twig');
        /** @var UserRepository $repo */
        $repo = $request->getAttribute('userRepo');
        $page = new Page($twig);

        $data = (array) $request->getParsedBody();
        $email = (string) ($data['email'] ?? '');
        $senha = (string) ($data['senha'] ?? '');

        $user = $repo->findByEmail($email);

        // Verifica senha E se o usuário tem permissão de admin
        if (
            $user === null ||
            !password_verify($senha, (string) $user['senha']) ||
            (int) ($user['is_admin'] ?? 0) !== 1
        ) {
            $response->getBody()->write($page->render('admin/login.html', [
                'erro' => 'Acesso negado. Credenciais inválidas ou sem permissão.',
            ]));
            return $response;
        }

        session_regenerate_id(true);
        $_SESSION['admin'] = [
            'id'         => $user['id'],
            'name'       => $user['name'],
            'email'      => $user['email'],
            'avatar'     => $user['avatar'] ?? null,
            'created_at' => $user['created_at'] ?? null,
        ];

        return $response
            ->withHeader('Location', '../admin')
            ->withStatus(302);
    });

    // Logout Admin
    $app->get('/admin/logout', function (Request $request, Response $response) {
        unset($_SESSION['admin']);

        return $response
            ->withHeader('Location', './login')
            ->withStatus(302);
    });
};