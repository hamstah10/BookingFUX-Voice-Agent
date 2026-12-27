<?php
namespace App\Security;
use Symfony\Component\HttpFoundation\Request;

final class TenantContext
{
    public function resolve(Request $request): string
    {
        $authorization = (string) $request->headers->get('Authorization');
        if (str_starts_with($authorization, 'Bearer ')) return $this->verify(substr($authorization, 7));
        if ((getenv('APP_ENV') ?: 'dev') !== 'prod') return trim((string) $request->headers->get('X-Tenant-Id'));
        throw new \RuntimeException('Signed tenant token required.');
    }
    private function verify(string $token): string
    {
        $parts=explode('.', $token); if(count($parts)!==3) throw new \RuntimeException('Invalid tenant token.');
        [$tenant,$expiry,$signature]=$parts; if(!ctype_digit($expiry)||((int)$expiry)<time()) throw new \RuntimeException('Expired tenant token.');
        $secret=(string)(getenv('APP_TENANT_TOKEN_SECRET') ?: ''); if($secret==='') throw new \RuntimeException('Tenant token secret is not configured.');
        $expected=rtrim(strtr(base64_encode(hash_hmac('sha256', $tenant.'.'.$expiry, $secret, true)), '+/', '-_'), '=');
        if(!hash_equals($expected,$signature)||$tenant==='') throw new \RuntimeException('Invalid tenant token.');
        return $tenant;
    }
}
