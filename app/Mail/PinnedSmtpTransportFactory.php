<?php

namespace App\Mail;

use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;

/**
 * Resolves SMTP destinations once and connects to that exact IP. TLS still
 * verifies the configured hostname, preventing DNS rebinding from redirecting
 * an administrative mail test to an internal service.
 */
class PinnedSmtpTransportFactory
{
    public function create(array $config): EsmtpTransport
    {
        $host = strtolower(rtrim((string) ($config['host'] ?? ''), '.'));
        $port = (int) ($config['port'] ?? 587);
        $mode = (string) ($config['encryption'] ?? 'tls');
        $localCapture = app()->environment(['local', 'testing'])
            && in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            && $port === 1025
            && $mode === 'none';

        if (! in_array($port, [465, 587], true) && ! $localCapture) {
            throw new \InvalidArgumentException('Unsupported SMTP destination.');
        }

        $ip = $localCapture ? '127.0.0.1' : $this->resolvePublicAddress($host);
        $socketHost = str_contains($ip, ':') ? '['.$ip.']' : $ip;
        $stream = new SocketStream;
        $stream->setHost($socketHost);
        $stream->setPort($port);
        $stream->setTimeout((float) ($config['timeout'] ?? 8));

        if (! $localCapture) {
            $stream->setStreamOptions(['ssl' => [
                'peer_name' => $host,
                'SNI_enabled' => true,
                'verify_peer' => true,
                'verify_peer_name' => true,
            ]]);
        }

        $implicitTls = $mode === 'ssl';
        $transport = new EsmtpTransport(
            $socketHost,
            $port,
            $implicitTls,
            null,
            app('log'),
            $stream,
        );
        $transport->setAutoTls($mode === 'tls');
        $transport->setRequireTls(! $localCapture);
        $transport->setUsername((string) ($config['username'] ?? ''));
        $transport->setPassword((string) ($config['password'] ?? ''));

        if (filled($config['local_domain'] ?? null)) {
            $transport->setLocalDomain((string) $config['local_domain']);
        }

        return $transport;
    }

    private function resolvePublicAddress(string $host): string
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $addresses = [$host];
        } else {
            $records = dns_get_record($host, DNS_A | DNS_AAAA);
            $addresses = collect($records ?: [])->pluck('ip')->merge(collect($records ?: [])->pluck('ipv6'))->filter()->unique()->values()->all();
        }

        if ($addresses === []) {
            throw new \InvalidArgumentException('SMTP host has no address.');
        }

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new \InvalidArgumentException('SMTP host resolves to a restricted network.');
            }
        }

        return $addresses[0];
    }
}
