<?php
declare(strict_types=1);

final class LoginAlerts
{
    private const DIRECTORY = __DIR__ . '/../config/alertes-connexion.local';
    private const HEADER = "<?php exit; ?>\n";
    private const SUFFIX = '.local.php';
    private const MAX_ALERTS = 100;
    private const MAX_IMAGE_BYTES = 200_000;

    public static function begin(string $identifier): ?string
    {
        $now = time();
        if (($_SESSION['login_photo_saved_at'] ?? 0) + 60 > $now) {
            return null;
        }
        $token = bin2hex(random_bytes(24));
        $_SESSION['login_photo'] = ['token' => $token, 'expires' => $now + 120, 'identifiant' => $identifier];
        return $token;
    }

    public static function receive(string $token, array $file): int
    {
        $ticket = $_SESSION['login_photo'] ?? null;
        if (isAdmin() || !$ticket || $ticket['expires'] < time() || !hash_equals($ticket['token'], $token)) {
            return 403;
        }
        unset($_SESSION['login_photo']);

        $path = $file['tmp_name'] ?? null;
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)
            || ($file['size'] ?? 0) > self::MAX_IMAGE_BYTES) {
            return 422;
        }
        $photo = file_get_contents($path, false, null, 0, self::MAX_IMAGE_BYTES + 1);
        $size = $photo === false ? false : @getimagesizefromstring($photo);
        if (!$size || strlen($photo) > self::MAX_IMAGE_BYTES || $size[2] !== IMAGETYPE_JPEG
            || $size[0] < 1 || $size[1] < 1 || max($size[0], $size[1]) > 640) {
            return 422;
        }

        if (!is_dir(self::DIRECTORY) && !@mkdir(self::DIRECTORY, 0700) && !is_dir(self::DIRECTORY)) {
            return 503;
        }
        $lock = @fopen(self::DIRECTORY . '/ecriture.lock', 'c');
        if ($lock === false) {
            return 503;
        }
        try {
            if (!flock($lock, LOCK_EX) || count(self::files()) >= self::MAX_ALERTS) {
                return 503;
            }
            $now = time();
            $id = $now . '-' . bin2hex(random_bytes(12));
            $payload = self::HEADER . json_encode([
                'identifiant' => $ticket['identifiant'] ?? $ticket['email'],
                'date' => $now,
                'photo' => base64_encode($photo),
            ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
            $temporary = self::DIRECTORY . '/envoi-' . $id . self::SUFFIX;
            if (@file_put_contents($temporary, $payload) !== strlen($payload)
                || !@rename($temporary, self::DIRECTORY . '/' . $id . self::SUFFIX)) {
                @unlink($temporary);
                return 503;
            }
            $_SESSION['login_photo_saved_at'] = $now;
            return 204;
        } finally {
            fclose($lock);
        }
    }

    public static function all(): array
    {
        $alerts = [];
        foreach (array_reverse(self::files()) as $path) {
            $id = basename($path, self::SUFFIX);
            $alert = self::find($id);
            if ($alert !== null) {
                unset($alert['photo']);
                $alerts[] = ['id' => $id] + $alert;
            }
        }
        return $alerts;
    }

    public static function find(string $id): ?array
    {
        $path = self::path($id);
        $contents = $path !== null ? @file_get_contents($path) : false;
        return $contents !== false && str_starts_with($contents, self::HEADER)
            ? json_decode(substr($contents, strlen(self::HEADER)), true) : null;
    }

    public static function delete(string $id): bool
    {
        $path = self::path($id);
        return $path !== null && @unlink($path);
    }

    private static function files(): array
    {
        return glob(self::DIRECTORY . '/[0-9]*-*' . self::SUFFIX) ?: [];
    }

    private static function path(string $id): ?string
    {
        return preg_match('/\A[0-9]{10}-[a-f0-9]{24}\z/', $id) ? self::DIRECTORY . '/' . $id . self::SUFFIX : null;
    }
}
