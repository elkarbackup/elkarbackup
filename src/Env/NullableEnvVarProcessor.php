<?php

namespace App\Env;

use Symfony\Component\DependencyInjection\EnvVarProcessorInterface;
use Symfony\Component\DependencyInjection\Exception\EnvNotFoundException;

/**
 * %env(nullable:FOO)% yields null when FOO is unset, empty or "null", else FOO as string.
 *
 * Symfony's own default:: processor would do the same, but declares "array" among its
 * types, which bundle config nodes typed as scalar (e.g. swiftmailer port, encryption,
 * auth_mode) reject at compile time. Swiftmailer only treats a real null as "not set".
 */
class NullableEnvVarProcessor implements EnvVarProcessorInterface
{
    public function getEnv(string $prefix, string $name, \Closure $getEnv)
    {
        try {
            $env = $getEnv($name);
        } catch (EnvNotFoundException $e) {
            return null;
        }

        return ('' === $env || 'null' === $env) ? null : $env;
    }

    public static function getProvidedTypes(): array
    {
        return ['nullable' => 'string'];
    }
}
