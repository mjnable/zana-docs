<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Zana\Cache\ArrayCache;
use Zana\Database\ConnectionFactory;
use Zana\Security\Passkey\DatabasePasskeyStore;
use Zana\Security\Passkey\Passkeys;
use Zana\Security\Passkey\PasskeysMigration;
use Zana\Security\PasswordHasher;
use Zana\Security\PasswordUserProviderInterface;
use Zana\Security\RateLimit\RateLimiter;
use Zana\Security\SecurityContext;
use Zana\Security\Session\SessionLogin;
use Zana\Security\TokenSigner;
use Zana\Security\UserInterface;
use Zana\Session\Session;

final readonly class Staff implements UserInterface
{
    public function __construct(public string $id, public string $email)
    {
    }

    public function identifier(): string
    {
        return $this->id;
    }

    public function roles(): array
    {
        return ['organizer'];
    }
}

final class StaffUsers implements PasswordUserProviderInterface
{
    /** @var array<string, array{user: Staff, hash: string}> */
    public array $rows = [];

    public function findByIdentifier(string $identifier): ?UserInterface
    {
        return $this->rows[$identifier]['user'] ?? null;
    }

    public function findByLogin(string $login): ?UserInterface
    {
        foreach ($this->rows as $row) {
            if ($row['user']->email === $login) {
                return $row['user'];
            }
        }

        return null;
    }

    public function passwordHashFor(UserInterface $user): ?string
    {
        return $this->rows[$user->identifier()]['hash'] ?? null;
    }
}

/**
 * Stands in for the browser and the phone: a P-256 key in a synced passkey, answering as navigator.credentials and
 * PublicKeyCredential.toJSON() do. In an application, passkeys.js posts this.
 */
final class Phone
{
    private OpenSSLAsymmetricKey $key;

    private string $id;

    private string $handle = '';

    public function __construct(private string $origin)
    {
        $options = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
        $config = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';   // OpenSSL on Windows needs one
        $key = openssl_pkey_new($options) ?: openssl_pkey_new($options + ['config' => $config]);
        assert($key instanceof OpenSSLAsymmetricKey);
        $this->key = $key;
        $this->id = random_bytes(32);
    }

    /**
     * The same phone, on a page of another site: a lookalike that relays the challenge.
     */
    public function on(string $origin): self
    {
        $phone = clone $this;
        $phone->origin = $origin;

        return $phone;
    }

    /** @param array<string, mixed> $options */
    public function create(array $options): string
    {
        $this->handle = self::bytes($options['user']['id']);
        $ec = (array) openssl_pkey_get_details($this->key)['ec'];
        $cose = "\xa5\x01\x02\x03\x26\x20\x01\x21\x58\x20" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . "\x22\x58\x20" . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
        $authData = hash('sha256', $options['rp']['id'], true) . "\x5d\0\0\0\0" . str_repeat("\0", 16) . "\0\x20" . $this->id . $cose;
        $attestation = "\xa3\x63fmt\x64none\x67attStmt\xa0\x68authData\x59" . pack('n', strlen($authData)) . $authData;

        return $this->answer(['clientDataJSON' => self::text($this->clientData('webauthn.create', $options['challenge'])), 'attestationObject' => self::text($attestation), 'transports' => ['internal', 'hybrid']]);
    }

    /** @param array<string, mixed> $options */
    public function get(array $options): string
    {
        $clientData = $this->clientData('webauthn.get', $options['challenge']);
        $authData = hash('sha256', $options['rpId'], true) . "\x1d\0\0\0\0";
        openssl_sign($authData . hash('sha256', $clientData, true), $signature, $this->key, OPENSSL_ALGO_SHA256);

        return $this->answer(['clientDataJSON' => self::text($clientData), 'authenticatorData' => self::text($authData), 'signature' => self::text((string) $signature), 'userHandle' => self::text($this->handle)]);
    }

    /** @param array<string, mixed> $response */
    private function answer(array $response): string
    {
        return (string) json_encode(['id' => self::text($this->id), 'rawId' => self::text($this->id), 'type' => 'public-key', 'response' => $response]);
    }

    private function clientData(string $type, string $challenge): string
    {
        return (string) json_encode(['type' => $type, 'challenge' => $challenge, 'origin' => $this->origin, 'crossOrigin' => false], JSON_UNESCAPED_SLASHES);
    }

    private static function text(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function bytes(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'));
    }
}

$hasher = new PasswordHasher(['cost' => 4], PASSWORD_BCRYPT);
$users = new StaffUsers();
$amani = new Staff('7', 'amani@example.com');
$users->rows['7'] = ['user' => $amani, 'hash' => $hasher->hash('correct horse')];
$db = ConnectionFactory::create(['driver' => 'sqlite', 'database' => ':memory:']);
(new PasskeysMigration())->up($db->schema());   // security:install-passkeys writes this migration
$cache = new ArrayCache();

// In an application, the provider builds Passkeys from config: security.passkeys.store "database", and app.url.
$passkeys = new Passkeys(new DatabasePasskeyStore($db), $users, new TokenSigner(str_repeat('s', 32)), $cache, 'billets.example.cd', 'Billets RDC', ['https://billets.example.cd']);
$phone = new Phone('https://billets.example.cd');

// region: register
// GET /account/passkeys/options: what passkeys.js gives the browser.
$options = $passkeys->registrationOptions($amani, $amani->email);
echo 'Asks for: ', $options['authenticatorSelection']['userVerification'], ' user verification, a ', $options['authenticatorSelection']['residentKey'], " discoverable passkey\n";

// POST /account/passkeys: the "passkey" field passkeys.js posts, with the CSRF token.
$credential = $passkeys->register($amani, $phone->create($options), 'Phone');
echo 'Registered: ', $credential->name, ', synced: ', $credential->backedUp ? 'yes' : 'no', "\n";
// endregion: register

$session = new Session();
$context = new SecurityContext();
$login = new SessionLogin($users, $hasher, $session, $context, new RateLimiter($cache), passkeys: $passkeys, passkeySecondFactor: true);

// region: sign-in
$posted = $phone->get($passkeys->authenticationOptions());   // nothing typed: the browser offers the passkey
$result = $login->signInWithPasskey($posted, '198.51.100.7');
echo 'With the passkey: ', $result->status, ', signed in as ', $context->user()?->identifier() ?? 'nobody', "\n";

$result = $login->signInWithPasskey($posted, '198.51.100.7');
echo 'The same answer again: ', $result->status, ' (', $result->failure, ")\n";

$result = $login->signInWithPasskey($phone->on('https://billets-rdc.example')->get($passkeys->authenticationOptions()), '198.51.100.7');
echo 'Relayed by a lookalike site: ', $result->status, ' (', $result->failure, ")\n";
// endregion: sign-in

$login->logout();

// region: second-factor
$result = $login->start('amani@example.com', 'correct horse', '198.51.100.7');
echo 'After the password: ', $result->status, ' (', implode(', ', $result->secondFactors), ")\n";

$result = $login->completeSecondFactorWithPasskey($phone->get($login->secondFactorPasskeyOptions() ?? []), '198.51.100.7');
echo 'With the passkey: ', $result->status, ', signed in as ', $context->user()?->identifier() ?? 'nobody', "\n";
// endregion: second-factor
