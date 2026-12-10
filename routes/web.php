<?php

declare(strict_types=1);

use Ecommerce\Ecommerce\Page;
use Ecommerce\Ecommerce\UserRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Twig\Environment;

return function (App $app) {
    $app->get('/', function (Request $request, Response $response) {
        /** @var Environment $twig */
        $twig = $request->getAttribute('twig');
        $page = new Page($twig);
        $html = $page->render('index.html', [
            'usuario' => $_SESSION['user'] ?? null,
        ]);
        $response->getBody()->write($html);
        return $response;
    });

    $app->get('/login', function (Request $request, Response $response) {
        /** @var Environment $twig */
        $twig = $request->getAttribute('twig');
        $page = new Page($twig);
        $response->getBody()->write($page->render('login.html', [
            'usuario' => $_SESSION['user'] ?? null,
        ]));
        return $response;
    });

    $app->post('/login', function (Request $request, Response $response) {
        /** @var Environment $twig */
        $twig = $request->getAttribute('twig');
        /** @var UserRepository $repo */
        $repo = $request->getAttribute('userRepo');
        $page = new Page($twig);

        $data = (array) $request->getParsedBody();
        $email = (string) ($data['email'] ?? '');
        $senha = (string) ($data['senha'] ?? '');

        $user = $repo->findByEmail($email);
        if ($user === null || !password_verify($senha, (string) $user['senha'])) {
            $response->getBody()->write($page->render('login.html', [
                'erro' => 'E-mail ou senha inválidos.',
            ]));
            return $response;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'    => $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'is_admin' => (int) ($user['is_admin'] ?? 0),
        ];

        return $response
            ->withHeader('Location', './')
            ->withStatus(302);
    });

    $app->get('/cadastro', function (Request $request, Response $response) {
        /** @var Environment $twig */
        $twig = $request->getAttribute('twig');
        $page = new Page($twig);
        $response->getBody()->write($page->render('cadastro.html'));
        return $response;
    });

    $app->post('/cadastro', function (Request $request, Response $response) {
        /** @var Environment $twig */
        $twig = $request->getAttribute('twig');
        /** @var UserRepository $repo */
        $repo = $request->getAttribute('userRepo');
        $page = new Page($twig);

        $data = (array) $request->getParsedBody();
        $name  = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $senha = (string) ($data['senha'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 6) {
            $response->getBody()->write($page->render('cadastro.html', [
                'erro' => 'Preencha nome, e-mail válido e senha com pelo menos 6 caracteres.',
            ]));
            return $response;
        }

        if ($repo->findByEmail($email) !== null) {
            $response->getBody()->write($page->render('cadastro.html', [
                'erro' => 'Este e-mail já está cadastrado.',
            ]));
            return $response;
        }

        $repo->create($name, $email, $senha);

        $response->getBody()->write($page->render('login.html', [
            'sucesso' => 'Cadastro realizado com sucesso. Faça login.',
        ]));
        return $response;
    });

    $app->get('/esqueci-senha', function (Request $request, Response $response) {
        /** @var Environment $twig */
        $twig = $request->getAttribute('twig');
        $page = new Page($twig);
        $response->getBody()->write($page->render('esqueci-senha.html'));
        return $response;
    });

    $app->post('/esqueci-senha', function (Request $request, Response $response) {
        /** @var Environment $twig */
        $twig = $request->getAttribute('twig');
        /** @var UserRepository $repo */
        $repo = $request->getAttribute('userRepo');
        $page = new Page($twig);

        $data = (array) $request->getParsedBody();
        $email     = trim((string) ($data['email'] ?? ''));
        $novaSenha = (string) ($data['nova_senha'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($novaSenha) < 6) {
            $response->getBody()->write($page->render('esqueci-senha.html', [
                'erro' => 'Informe um e-mail válido e uma nova senha com pelo menos 6 caracteres.',
            ]));
            return $response;
        }

        if ($repo->findByEmail($email) === null) {
            $response->getBody()->write($page->render('esqueci-senha.html', [
                'erro' => 'Nenhuma conta encontrada com esse e-mail.',
            ]));
            return $response;
        }

        $repo->updatePasswordByEmail($email, $novaSenha);

        $response->getBody()->write($page->render('login.html', [
            'sucesso' => 'Senha redefinida com sucesso. Entre com a nova senha.',
        ]));
        return $response;
    });

    $app->get('/logout', function (Request $request, Response $response) {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        return $response
            ->withHeader('Location', './login')
            ->withStatus(302);
    });

    $app->get('/teste-dados', function (Request $request, Response $response) {
        try {
            $pdo = new \PDO(
                'mysql:host=127.0.0.1;dbname=ecommerce_db;charset=utf8mb4',
                'root',
                '',
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
            );

            $stmt = $pdo->query('SELECT * FROM usuarios');
            $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $response->getBody()->write((string) json_encode($results, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            $response->getBody()->write('Erro ao consultar banco de dados: ' . $e->getMessage());
            return $response->withStatus(500);
        }
    });

};