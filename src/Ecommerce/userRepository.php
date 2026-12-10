<?php

declare(strict_types=1);

namespace Ecommerce\Ecommerce;

use PDO;

class UserRepository
{
    public function __construct(
        private PDO $pdo
    ) {
    }
    
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, email, senha, is_admin, avatar, created_at FROM usuarios WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function create(string $name, string $email, string $plainPassword): bool
    {
        $hash = password_hash($plainPassword, PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare(
            'INSERT INTO usuarios (name, email, senha) VALUES (:name, :email, :senha)'
        );

        return $stmt->execute([
            'name'  => trim($name),
            'email' => mb_strtolower(trim($email)),
            'senha' => $hash,
        ]);
    }

    public function updatePasswordByEmail(string $email, string $newPlainPassword): bool
    {
        $hash = password_hash($newPlainPassword, PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare(
            'UPDATE usuarios SET senha = :senha WHERE email = :email'
        );

        return $stmt->execute([
            'senha' => $hash,
            'email' => mb_strtolower(trim($email)),
        ]);
    }
}