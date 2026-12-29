<?php
declare(strict_types=1);

final class AdminAccounts
{
    private const FILE = __DIR__ . '/admin.local.php';
    private const IDENTIFIER = '/\A[A-Za-z0-9_.-]{3,60}\z/';
    private const DUMMY_HASH = '$2y$10$FBpOVvYYajeZcrpkEYi2PudQKRyK8QEbZA4SYRbpvQBCexy0SjJnO';

    public function configured(): bool
    {
        return $this->read() !== [];
    }

    public function authenticates(string $user, string $password): bool
    {
        if ((!self::validEmail($user) && !preg_match(self::IDENTIFIER, $user))
            || strlen($password) > 72 || str_contains($password, "\0")) {
            return false;
        }
        $accounts = $this->read();
        $hash = $accounts[self::validEmail($user) ? strtolower($user) : $user] ?? null;
        return password_verify($password, $hash ?? self::DUMMY_HASH) && $hash !== null;
    }

    public static function validEmail(string $email): bool
    {
        return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function hasEmail(string $email): bool
    {
        return self::validEmail($email) && isset($this->read()[strtolower($email)]);
    }

    public function create(string $email, string $password, string $confirmation): array
    {
        $errors = [];
        if (!self::validEmail($email)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide contenant @.';
        }
        if (mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            $errors['mot_de_passe'] = 'Utilisez au moins 12 caractères et au maximum 72 octets.';
        } elseif (!preg_match('/\p{Lu}/u', $password) || !preg_match('/\p{Ll}/u', $password)
            || !preg_match('/\d/', $password) || !preg_match('/[\p{P}\p{S}]/u', $password)) {
            $errors['mot_de_passe'] = 'Ajoutez une majuscule, une minuscule, un chiffre et un symbole.';
        }
        if ($confirmation === '' || !hash_equals($password, $confirmation)) {
            $errors['confirmation'] = 'Les deux mots de passe doivent être identiques.';
        }
        if ($errors !== []) {
            return $errors;
        }

        $email = strtolower($email);
        // Verrouiller d’abord les comptes utilisateurs, comme lors de l’inscription publique.
        require_once __DIR__ . '/comptes.php';
        if (App\Models\Utilisateur::findByEmail($email) !== null) {
            return ['email' => 'Cette adresse e-mail est déjà utilisée.'];
        }
        $lock = fopen(self::FILE . '.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Impossible de créer le verrou des comptes administrateur.');
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Impossible de verrouiller les comptes administrateur.');
            }
            $accounts = $this->read();
            if (isset($accounts[$email])) {
                return ['email' => 'Cette adresse e-mail est déjà utilisée.'];
            }
            $accounts[$email] = password_hash($password, PASSWORD_BCRYPT);
            $this->write($accounts);
        } finally {
            fclose($lock);
        }
        return [];
    }

    private function read(): array
    {
        if (!is_file(self::FILE)) {
            return [];
        }
        $data = require self::FILE;
        if (isset($data['user'], $data['hash']) && is_string($data['user']) && is_string($data['hash'])) {
            return [$data['user'] => $data['hash']];
        }
        if (!is_array($data['accounts'] ?? null)) {
            throw new RuntimeException('Configuration des comptes administrateur invalide.');
        }
        return $data['accounts'];
    }

    private function write(array $accounts): void
    {
        $source = "<?php\nreturn " . var_export(['accounts' => $accounts], true) . ";\n";
        $temporary = tempnam(dirname(self::FILE), 'vitacalc-');
        if ($temporary === false) {
            throw new RuntimeException('Impossible de préparer le fichier de comptes.');
        }
        try {
            if (file_put_contents($temporary, $source) !== strlen($source) || !rename($temporary, self::FILE)) {
                throw new RuntimeException('Impossible d’enregistrer le compte administrateur.');
            }
            if (function_exists('opcache_invalidate')) {
                opcache_invalidate(self::FILE, true);
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
