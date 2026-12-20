<?php

declare(strict_types=1);

function recaptchaLoadRuntimeConfig(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $root = dirname(__DIR__);
    $configuredPath = getenv('CYFAIRSTUDIO_CONFIG');
    $paths = array_filter([
        is_string($configuredPath) && $configuredPath !== '' ? $configuredPath : null,
        dirname($root) . DIRECTORY_SEPARATOR . 'cyfairstudio_config.php',
        $root . DIRECTORY_SEPARATOR . 'cyfairstudio_config.php',
    ]);

    foreach ($paths as $path) {
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
}

function recaptchaConfigValue(string $environmentName, string $constantName, string $default = ''): string
{
    recaptchaLoadRuntimeConfig();
    $environmentValue = getenv($environmentName);
    if (is_string($environmentValue) && $environmentValue !== '') {
        return trim($environmentValue);
    }

    if (defined($constantName)) {
        return trim((string) constant($constantName));
    }

    return $default;
}

function recaptchaIsLocalRequest(?array $server = null): bool
{
    $server ??= $_SERVER;
    $environment = strtolower(recaptchaConfigValue(
        'RECAPTCHA_ENVIRONMENT',
        'RECAPTCHA_ENVIRONMENT',
        ''
    ));
    if (in_array($environment, ['local', 'development', 'dev', 'disabled'], true)) {
        return true;
    }

    $host = strtolower(trim((string) ($server['HTTP_HOST'] ?? $server['SERVER_NAME'] ?? '')));
    if (str_starts_with($host, '[')) {
        $closingBracket = strpos($host, ']');
        $host = $closingBracket === false ? trim($host, '[]') : substr($host, 1, $closingBracket - 1);
    } elseif (filter_var($host, FILTER_VALIDATE_IP) === false) {
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;
    }

    if ($host === 'localhost' || str_ends_with($host, '.localhost')
        || str_ends_with($host, '.local') || str_ends_with($host, '.test')
        || str_ends_with($host, '.invalid')) {
        return true;
    }

    if (filter_var($host, FILTER_VALIDATE_IP) === false) {
        return false;
    }

    return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
}

function recaptchaSiteKey(): string
{
    return recaptchaConfigValue('RECAPTCHA_SITE_KEY', 'RECAPTCHA_SITE_KEY');
}

function recaptchaSecretKey(): string
{
    return recaptchaConfigValue('RECAPTCHA_SECRET_KEY', 'RECAPTCHA_SECRET_KEY');
}

function recaptchaAction(): string
{
    return recaptchaConfigValue('RECAPTCHA_ACTION', 'RECAPTCHA_ACTION', 'contact');
}

function recaptchaIsEnabled(): bool
{
    return !recaptchaIsLocalRequest()
        && recaptchaSiteKey() !== ''
        && recaptchaSecretKey() !== '';
}

function recaptchaVerifyToken(string $token, string $remoteIp = ''): array
{
    if (recaptchaIsLocalRequest()) {
        return ['success' => true, 'score' => 1.0, 'action' => 'local_bypass'];
    }

    if (recaptchaSiteKey() === '' || recaptchaSecretKey() === '') {
        error_log('reCAPTCHA is required on this host, but its keys are not configured.');
        return [
            'success' => false,
            'message' => 'The contact form is not configured correctly. Please contact the site owner directly.',
        ];
    }

    if ($token === '') {
        return ['success' => false, 'message' => 'The security check was not completed.'];
    }

    $payload = [
        'secret' => recaptchaSecretKey(),
        'response' => $token,
    ];
    if ($remoteIp !== '') {
        $payload['remoteip'] = $remoteIp;
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($payload),
            'timeout' => 10,
            'ignore_errors' => true,
        ],
    ]);

    $response = @file_get_contents(
        'https://www.google.com/recaptcha/api/siteverify',
        false,
        $context
    );
    if ($response === false) {
        error_log('reCAPTCHA verification request failed.');
        return ['success' => false, 'message' => 'The security check could not be completed.'];
    }

    $result = json_decode($response, true);
    if (!is_array($result) || empty($result['success'])) {
        $codes = isset($result['error-codes']) && is_array($result['error-codes'])
            ? implode(', ', $result['error-codes'])
            : 'unknown error';
        error_log('reCAPTCHA rejected a contact form token: ' . $codes);
        return ['success' => false, 'message' => 'The security check failed. Please refresh and try again.'];
    }

    $expectedAction = recaptchaAction();
    $minimumScore = (float) recaptchaConfigValue(
        'RECAPTCHA_MIN_SCORE',
        'RECAPTCHA_MIN_SCORE',
        '0.5'
    );
    $minimumScore = max(0.0, min(1.0, $minimumScore));
    $score = (float) ($result['score'] ?? 0);

    if (($result['action'] ?? '') !== $expectedAction || $score < $minimumScore) {
        error_log(sprintf(
            'reCAPTCHA rejected contact action "%s" with score %.2f.',
            (string) ($result['action'] ?? ''),
            $score
        ));
        return ['success' => false, 'message' => 'This submission could not be verified. Please try again.'];
    }

    return $result;
}
