<?php

/** Loads project-level .env values without replacing variables set by the server. */
function app_env(string $name, string $default = ''): string
{
    $fromServer = getenv($name);
    if ($fromServer !== false && trim((string)$fromServer) !== '') {
        return trim((string)$fromServer);
    }

    static $values = null;
    if ($values === null) {
        $values = [];
        $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
        if (is_file($file) && is_readable($file)) {
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $index => $line) {
                if ($index === 0) {
                    $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
                }
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strncmp($line, 'export ', 7) === 0) {
                    if (strncmp($line, 'export ', 7) === 0) {
                        $line = ltrim(substr($line, 7));
                    } else {
                        continue;
                    }
                }
                $pos = strpos($line, '=');
                if ($pos === false) {
                    continue;
                }
                $key = trim(substr($line, 0, $pos));
                $value = trim(substr($line, $pos + 1));
                if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
                    continue;
                }
                if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
                    $value = substr($value, 1, -1);
                } else {
                    $value = trim(preg_replace('/\s+#.*$/', '', $value));
                }
                $values[$key] = $value;
            }
        }
    }

    return $values[$name] ?? $default;
}
