<?php

namespace App\Modules\Integrations\Support;

use App\Modules\Integrations\Exceptions\UnsafeWebhookUrl;
use Closure;

/**
 * Makes sure a webhook leaves our network.
 *
 * Customers choose the address, but our server makes the call. Without this
 * check they could reach the database, the AI or a cloud provider's internal
 * services.
 */
class PublicAddress
{
    /** @param (Closure(string): list<string>)|null $resolver Looks up a host's IP addresses. Replaced in tests. */
    public function __construct(private ?Closure $resolver = null) {}

    /**
     * Returns the host and the exact IP address to connect to. The caller must
     * use that IP: looking the name up again could give a different, private one.
     *
     * @return array{host: string, ip: string}
     */
    public function resolve(string $url): array
    {
        $parts = parse_url($url);
        $host = trim((string) ($parts['host'] ?? ''), '[]');

        if ($parts === false || ($parts['scheme'] ?? '') !== 'https' || $host === '' || isset($parts['user']) || isset($parts['pass']) || ($parts['port'] ?? 443) !== 443) {
            throw UnsafeWebhookUrl::invalid();
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : ($this->resolver ?? $this->lookUp(...))($host);

        if ($addresses === []) {
            throw UnsafeWebhookUrl::notFound();
        }

        // Every address must be public. One private address among them is a trick.
        if (array_filter($addresses, fn (string $ip) => ! $this->isPublic($ip)) !== []) {
            throw UnsafeWebhookUrl::notPublic();
        }

        return ['host' => $host, 'ip' => $addresses[0]];
    }

    public function isPublic(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
            return false;
        }

        $bytes = (string) inet_pton($ip);

        // PHP counts these as public: group addresses, and IPv6 addresses that
        // translate to an IPv4 one, which may be private.
        return strlen($bytes) === 4
            ? ord($bytes[0]) < 224
            : $bytes[0] !== "\xff" && ! str_starts_with($bytes, "\x00\x64\xff\x9b");
    }

    /**
     * The two kinds of address are looked up separately, so a short failure of
     * one does not hide the other. IPv4 comes first, because not every server
     * can use IPv6.
     *
     * @return list<string>
     */
    private function lookUp(string $host): array
    {
        $ipv4 = array_column(@dns_get_record($host, DNS_A) ?: [], 'ip') ?: (gethostbynamel($host) ?: []);
        $ipv6 = array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');

        return [...$ipv4, ...$ipv6];
    }
}
