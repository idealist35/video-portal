<?php
declare(strict_types=1);

final class PortalInstance
{
    public string $baseUrl;
    private string $dir;
    /** @var resource */
    private $process;

    /** @param array<string, string> $env */
    public function __construct(string $repoRoot, array $env)
    {
        $this->dir = sys_get_temp_dir() . '/vp-http-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/data', 0777, true);
        $clone = PHP_OS_FAMILY === 'Darwin' ? 'cp -cR' : 'cp -R';
        foreach (['api', 'emails', 'includes', 'migrations', 'public', 'templates', 'vendor', 'composer.json'] as $item) {
            if (file_exists("$repoRoot/$item")) {
                exec(sprintf('%s %s %s', $clone, escapeshellarg("$repoRoot/$item"), escapeshellarg("$this->dir/$item")), $out, $code);
                if ($code !== 0) {
                    throw new RuntimeException("copy failed: $item");
                }
            }
        }

        $port = freePort();
        $this->baseUrl = "http://127.0.0.1:$port";
        $this->process = startServer($this->dir, $port, ['-t', 'public', 'public/index.php'], $env + [
            'SITE_TITLE' => 'Test Portal',
            'SITE_URL' => $this->baseUrl,
            'SMTP_HOST' => '127.0.0.1',
            'SMTP_PORT' => '9',
        ]);
    }

    public function client(): HttpClient
    {
        return new HttpClient($this->baseUrl, $this->dir . '/jar-' . bin2hex(random_bytes(4)) . '.txt');
    }

    public function dbPath(): string
    {
        return $this->dir . '/data/portal.db';
    }

    public function stop(): void
    {
        stopServer($this->process, $this->dir, 'server');
    }
}

final class FakeSp
{
    public string $baseUrl;
    public string $apiUrl;
    private string $dir;
    /** @var resource */
    private $process;
    /** @var resource */
    private $apiProcess;

    public function __construct(string $portalToken)
    {
        $this->dir = sys_get_temp_dir() . '/vp-fake-sp-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
        mkdir("$this->dir/api");
        $env = [
            'FAKE_SP_STATE' => "$this->dir/calls.json",
            'FAKE_SP_PORTAL_FILE' => "$this->dir/portal_url",
            'FAKE_SP_PORTAL_TOKEN' => $portalToken,
        ];
        $port = freePort();
        $this->baseUrl = "http://127.0.0.1:$port";
        $this->process = startServer($this->dir, $port, [__DIR__ . '/fake_sp.php'], $env + ['FAKE_SP_ROLE' => 'tds']);
        $apiPort = freePort();
        $this->apiUrl = "http://127.0.0.1:$apiPort";
        $this->apiProcess = startServer("$this->dir/api", $apiPort, [__DIR__ . '/fake_sp.php'], $env + ['FAKE_SP_ROLE' => 'api']);
    }

    public function attach(PortalInstance $portal): void
    {
        file_put_contents("$this->dir/portal_url", $portal->baseUrl);
    }

    /** @return list<array<string, string>> */
    public function calls(?string $method = null): array
    {
        $calls = is_file("$this->dir/calls.json") ? (json_decode((string) file_get_contents("$this->dir/calls.json"), true) ?: []) : [];
        return array_values(array_filter($calls, static fn (array $c): bool => $method === null
            || ($c['method'] ?? $c['path']) === $method));
    }

    public function stop(): void
    {
        stopServer($this->apiProcess, "$this->dir/api", 'fake SP api');
        stopServer($this->process, $this->dir, 'fake SP');
    }
}

final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(public int $status, public array $headers, public string $body)
    {
    }

    public function location(): string
    {
        return $this->headers['location'] ?? '';
    }

    public function json(): mixed
    {
        return json_decode($this->body, true);
    }

    public function has(string $needle): bool
    {
        return str_contains($this->body, $needle);
    }
}

final class HttpClient
{
    public function __construct(private string $baseUrl, private string $jar)
    {
    }

    /**
     * @param array<string, string>|string|null $body
     * @param list<string> $headers
     */
    public function request(string $method, string $path, $body = null, array $headers = []): Response
    {
        $ch = curl_init($this->baseUrl . $path);
        $responseHeaders = [];
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$responseHeaders): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return strlen($line);
            },
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? http_build_query($body) : $body);
        }
        $raw = curl_exec($ch);
        if ($raw === false) {
            throw new RuntimeException(curl_error($ch));
        }
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        return new Response($status, $responseHeaders, (string) $raw);
    }

    public function get(string $path): Response
    {
        return $this->request('GET', $path);
    }

    /**
     * @param array<string, string> $fields
     */
    public function post(string $path, array $fields): Response
    {
        return $this->request('POST', $path, $fields);
    }

    /**
     * @param array<string, string> $fields
     */
    public function submit(string $formPath, string $postPath, array $fields): Response
    {
        $page = $this->get($formPath);
        if (preg_match('/name="csrf_token" value="([a-f0-9]+)"/', $page->body, $m) === 1) {
            $fields['csrf_token'] = $m[1];
        }
        return $this->post($postPath, $fields);
    }

    /** @param array<string, mixed>|null $payload */
    public function api(string $method, string $path, ?string $token, ?array $payload = null): Response
    {
        $headers = ['Content-Type: application/json'];
        if ($token !== null) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        return $this->request($method, $path, $payload === null ? null : (string) json_encode($payload), $headers);
    }
}

final class Suite
{
    public static int $serverProblems = 0;
    private int $passed = 0;
    /** @var list<string> */
    private array $failures = [];

    public function check(string $name, bool $ok, string $detail = ''): void
    {
        if ($ok) {
            $this->passed++;
            echo "  ok    $name\n";
            return;
        }
        $this->failures[] = $name;
        echo "  FAIL  $name" . ($detail !== '' ? "  [$detail]" : '') . "\n";
    }

    public function section(string $title): void
    {
        echo "\n$title\n";
    }

    public function finish(): int
    {
        $total = $this->passed + count($this->failures);
        echo "\n{$this->passed}/$total passed, server log problems: " . self::$serverProblems . "\n";
        return $this->failures === [] && self::$serverProblems === 0 ? 0 : 1;
    }
}

function signedIn(Response $page): bool
{
    return preg_match('/href="(\/logout|[^"]*[?&]confirm=logout)"/', $page->body) === 1;
}

function flashText(Response $page): string
{
    return preg_match('/<div class="flash flash--\w+" role="status">\s*(.*?)\s*<\/div>/s', $page->body, $m) === 1
        ? html_entity_decode($m[1])
        : '';
}

function phoneLogin(HttpClient $c, string $phone, ?string $next = null): Response
{
    return $c->submit('/login', '/login', ['phone' => $phone] + ($next === null ? [] : ['next' => $next]));
}

/** @param array<string, string> $extra */
function blUser(HttpClient $admin, string $phone, ?string $until, array $extra = []): Response
{
    return $admin->api('POST', '/api/users', TOKEN, $extra + [
        'email' => $phone . '@msisdn.com',
        'password' => bin2hex(random_bytes(12)),
        'phone' => $phone,
        'source' => 'bl',
        'subscription_until' => $until,
    ]);
}

/**
 * @param list<string> $router
 * @param array<string, string> $env
 * @return resource
 */
function startServer(string $dir, int $port, array $router, array $env)
{
    $log = "$dir/server.log";
    $process = proc_open(
        [PHP_BINARY, '-d', 'display_errors=0', '-d', 'log_errors=1', '-d', 'error_reporting=-1', '-S', "127.0.0.1:$port", ...$router],
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
        $pipes,
        $dir,
        $env + ['PATH' => (string) getenv('PATH')]
    );
    for ($i = 0; $i < 100; $i++) {
        $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
        if ($socket) {
            fclose($socket);
            return $process;
        }
        usleep(50000);
    }
    throw new RuntimeException('server did not start, see ' . $log);
}

/** @param resource $process */
function stopServer($process, string $dir, string $name): void
{
    $pid = (int) (proc_get_status($process)['pid'] ?? 0);
    if ($pid > 0) {
        exec('pkill -TERM -P ' . $pid);
    }
    proc_terminate($process);
    proc_close($process);
    $log = (string) @file_get_contents("$dir/server.log");
    if (preg_match_all('/^.*PHP (?:Fatal|Warning|Notice|Deprecated|Parse).*$/m', $log, $m) > 0) {
        echo "\n  $name log:\n    " . implode("\n    ", array_unique($m[0])) . "\n";
        Suite::$serverProblems += count($m[0]);
    }
    exec('rm -rf ' . escapeshellarg($dir));
}

function freePort(): int
{
    $server = stream_socket_server('tcp://127.0.0.1:0');
    $name = stream_socket_get_name($server, false);
    fclose($server);
    return (int) substr((string) strrchr((string) $name, ':'), 1);
}
