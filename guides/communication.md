# Communication: email and SMS

`mj-zana/communication` sends email through Symfony Mailer transports,
with safe sender rules, and [SMS](#new-in-246-sms) through a provider you
choose. Both have a recorder for tests.

```
composer require mj-zana/communication
```

## Sending

Messages are immutable. The From address comes from configuration, and a
visitor's address goes in Reply-To:

<!-- example: examples/guides/communication.php#send -->
```php
// CommunicationServiceProvider builds this from mail.*; with mail.dsn "memory://" the mailer is a recorder.
$mailer = new MailRecorder(new MailRules(new Address('website@example.com', 'Example')));

$mailer->send(Message::create()
    ->to('contact@example.com')
    ->replyTo(new Address('ada@visitor.example', 'Ada'))   // the visitor: Reply-To, never From
    ->subject('New message from the website')
    ->text('Hello!'));

$sent = $mailer->last();
echo 'From: ', $sent?->from, "\n";
echo 'Reply-To: ', $sent?->replyTo[0] ?? '', "\n";
```

## The rules

The mailer refuses messages that would spoof a sender, inject headers, or
miss a part:

<!-- example: examples/guides/communication.php#rules -->
```php
foreach ([
    static fn () => $mailer->send(Message::create()->from('ada@visitor.example')->to('contact@example.com')->subject('Hi')->text('x')),
    static fn () => Message::create()->subject("Hi\r\nBcc: everyone@example.com"),
    static fn () => $mailer->send(Message::create()->to('contact@example.com')->text('No subject')),
] as $attempt) {
    try {
        $attempt();
    } catch (MailException $e) {
        echo $e->getMessage(), "\n";
    }
}
```

<!-- example: examples/guides/communication.out -->
```text
From: Example <website@example.com>
Reply-To: Ada <ada@visitor.example>
The application may not send from ada@visitor.example; use mail.from or list it in mail.allowed_from, and put visitors' addresses in Reply-To.
The subject cannot contain line breaks.
A message needs a subject.
```

## In an application

Register `CommunicationServiceProvider` and configure `config/mail.php`:

```php
return [
    'dsn' => 'smtp://user:pass@mail.example.com:587',   // memory:// records instead (the default)
    'from' => ['address' => 'website@example.com', 'name' => 'Example'],
    'allowed_from' => ['newsletter@example.com'],      // other senders the application may use
    'reply_to' => 'contact@example.com',               // optional default
];
```

- **Inject `MailerInterface`** wherever mail is sent. In the application
  layer, prefer your own port, such as a `ContactNotifier` interface, and
  implement it with the mailer ([the website cookbook](../cookbook/website.md)).
- **Transports:** any Symfony Mailer DSN works: `smtp://`, `sendmail://` or
  `null://`. Keep the DSN in the environment: `APP_MAIL__DSN`.
- **Tests:** with `mail.dsn: memory://`, the mailer is a `MailRecorder`.
  `mj-zana/testing` adds `assertMailSent()` and `assertNoMailSent()`
  ([testing](testing.md)).

## Rules worth knowing

- **From is never user input.** A From other than `mail.from` or
  `mail.allowed_from` is refused. This keeps SPF and DMARC aligned, and no
  one can send as someone else.
- **Required:** at least one recipient, a subject, and a text or HTML body.
- **Line breaks** in a subject, a header or an address name are refused.
- **Transport failures** throw `MailException`, with the transport's error
  as the previous exception.
- **Bodies:** for HTML email, render it with the view package and pass the
  string to `html()`.

## New in 2.2: newsletters

`Newsletter` manages subscriptions with double opt-in:

```php
$newsletter->subscribe($email, $locale, fn (string $token): Message => Message::create()
    ->subject($t->translate('newsletter.confirm.subject'))
    ->text($t->translate('newsletter.confirm.body', ['url' => $urls->generate('newsletter.confirm', ['token' => $token])])));

$newsletter->confirm($token);       // from the link in that email
$newsletter->unsubscribe($token);   // from the link in every newsletter
```

- An address is added only once its owner confirms; the link expires.
- `subscribe()` behaves the same for new and existing addresses, so the
  form does not reveal who is subscribed.
- `send()` gives every newsletter `List-Unsubscribe` and one-click
  unsubscribe headers. Unsubscribe links work without login and delete the
  address.
- Links are signed with `mail.newsletter.secret` (else `security.secret`).
- Subscribers are kept in the database with `DatabaseSubscriberStore`
  (create the table with `DatabaseSubscriberStore::createTable()`), or in
  memory for tests.
- **`subscribe()` can throw `MailException`** after it saved the pending
  subscriber, when the confirmation cannot be sent. Catch it and ask the
  visitor to try again: subscribing again sends a new confirmation.

## New in 2.6: trying the mail settings

```
php bin/console mail:test you@example.com
```

It sends a test message with the application's settings and prints the
mail server's conversation, so a refused sender, a wrong password or port,
or a certificate that does not match shows at once. The DSN's password is
masked and the login lines are hidden. On shared hosting without SSH, run
it once from a cron job: its output arrives by email. It needs
`mj-zana/console`.

In production, a deployment check warns (at startup and in `doctor`) when
`mail.dsn` is unset (`memory://` records messages) or `null://`: forms
would look successful while nobody receives anything.

## New in 2.46: SMS

`SmsSenderInterface` sends an SMS through a provider chosen by
configuration, so changing provider changes no code. Two providers for the
Democratic Republic of Congo are built in, Coussema and PlexiSMS, and
[you can add yours](#another-sms-provider).

> Both adapters were written from the providers' documentation and tested
> against simulated answers. They have not been confirmed with a real account
> yet: try yours with `sms:test` before you rely on it.

<!-- example: examples/guides/sms.php#send -->
```php
$submission = $sms->send(new SmsMessage(
    to: '+243810000000',
    text: 'Your order 1042 is ready.',
    reference: 'order-1042',
    idempotencyKey: 'order-1042-ready',   // new for each SMS, kept for its retries
));

echo $submission->messageId, ': ', $submission->status->value, "\n";   // keep the id: delivery reports name it
echo $submission->status === DeliveryStatus::Delivered ? 'delivered' : 'accepted, not delivered yet', "\n";
```

- **The number** is in international format, with its `+`. A national number
  is refused: only your application knows its country.
- **Accepted is not delivered.** `send()` never answers `Delivered`; a
  [delivery report](#delivery-reports) does.
- **What stays yours:** the texts, when to send them, retries and queues, and
  keeping the message ids. For sign-in and phone codes, use
  [`OneTimeCodes`](security.md) and send the code it gives you.

### SMS settings

```php
// config/sms.php
return [
    'provider' => 'coussema',   // or 'plexisms', or 'memory' to record only
    'sender' => 'MyShop',       // the default sender ID, as approved by the provider
];
```

| Provider | Credential | For delivery callbacks |
|---|---|---|
| `coussema` | `APP_SMS__PROVIDERS__COUSSEMA__API_KEY` | `APP_SMS__PROVIDERS__COUSSEMA__WEBHOOK_SECRET` |
| `plexisms` | `APP_SMS__PROVIDERS__PLEXISMS__TOKEN` | `APP_SMS__PROVIDERS__PLEXISMS__WEBHOOK_SECRET` |

Keep them in the environment. `sms.providers.plexisms.type` is
`transactional` or `promotional`; `sms.providers.<name>.endpoint` replaces a
provider's address, HTTPS only.

The provider is reached through a PSR-18 client, which the application
installs (`composer require symfony/http-client`) and registers with time
limits, no redirects and no retries:

```php
$services->singleton(\Psr\Http\Client\ClientInterface::class, static fn () => new \Symfony\Component\HttpClient\Psr18Client(
    \Symfony\Component\HttpClient\HttpClient::create(['timeout' => 5, 'max_duration' => 15, 'max_redirects' => 0]),
));
```

`check` reports settings with which every SMS would fail (`sms.config`,
`sms.http_client`). Without `sms.provider`, `send()` throws; with `memory` in
production, a deployment check warns. Then send yourself a real one, which
the provider charges for:

```
php bin/console sms:test +243810000000
```

### When an SMS fails

`send()` throws `SmsException` unless the provider confirmed it accepted the
SMS. After a timeout nobody knows, so two questions have separate answers:

<!-- example: examples/guides/sms.php#errors -->
```php
try {
    $sms->send(new SmsMessage('+243810000000', 'Your order 1042 is ready.', idempotencyKey: 'order-1042-ready'));
} catch (SmsException $e) {
    echo $e->failure->value, ': ', $e->getMessage(), "\n";
    echo 'Same provider, same key, again: ', $e->safeToRetry ? 'safe' : 'may send it twice', "\n";
    echo 'Another provider: ', $e->mayHaveBeenSent ? 'may send it twice' : 'safe', "\n";
}
```

<!-- example: examples/guides/sms.out -->
```text
memory-1: submitted
accepted, not delivered yet
unconfirmed: Acme did not answer.
Same provider, same key, again: safe
Another provider: may send it twice
```

| `$e->failure` | Meaning | `safeToRetry` | `mayHaveBeenSent` |
|---|---|---|---|
| `InvalidMessage` | The number, text, sender or reference is refused | no | no |
| `Misconfigured` | No provider, credential or HTTP client, or the credential is refused | no | no |
| `Refused` | Another refusal, such as a sender ID that is not approved | no | no |
| `InsufficientBalance` | Top up, then send with a new idempotency key | no | no |
| `RateLimited`, `Unavailable` | Not sent. Wait `$e->retryAfter` seconds when it is given | yes | no |
| `Unconfirmed` | A timeout, a server error, an unreadable answer | only with an idempotency key the provider honours | yes |

- **Zana never retries, and never changes provider by itself.** Put retries
  in a [queued job](queue.md), and retry only when `safeToRetry` is true.
- **Idempotency:** Coussema honours the key for 24 hours; after that the same
  key can send a second SMS. PlexiSMS documents no such protection, so its
  unconfirmed SMS are never safe to retry.
- **The message can be logged.** It never holds the credential, the number,
  the text or the provider's raw answer.

### Delivery reports

The provider calls a route of yours. Declare its address in the provider's
dashboard or API, and set the secret it gives you:

```php
#[Route('/webhooks/sms/coussema', methods: ['POST'])]
#[PublicRoute('Signed by the SMS provider')]
#[WithoutCsrf]
public function __invoke(ServerRequestInterface $request): ResponseInterface
{
    try {
        $report = $this->reports->fromCallback('coussema', $request);   // SmsReports
    } catch (SmsException) {
        return new Response(401);
    }
    if ($report !== null) {   // null: a genuine callback about something else
        $this->inbox->once('sms.reports', $report->dedupeKey, fn () => $this->messages->record($report));
    }

    return new Response(204);
}
```

- **The signature is checked before anything is read,** and Coussema's
  callbacks must be less than five minutes old. PlexiSMS signs no time, so an
  old callback can be replayed: the [inbox](outbox.md) and `dedupeKey` keep it
  from counting twice.
- **Reports come late, twice or out of order.** Once
  `$status->isFinal()`, keep the status you have.
- **An unknown message id** is yours to judge. Answer 204 all the same, or the
  provider keeps calling.
- **PlexiSMS's per-message `callback_url` is not used,** since those callbacks
  are not signed. Declare an endpoint on the account instead.
- **To ask instead of waiting:** `$reports->lookup($provider, $messageId)`.
- **After a change of provider,** keep the old one's settings: its last
  reports are read by name.

### Another SMS provider

Implement `SmsProviderInterface`, and register it under a name:

<!-- example: examples/guides/sms.php#provider -->
```php
final class AcmeSms implements SmsProviderInterface
{
    public function submit(#[\SensitiveParameter] SmsMessage $message): SmsSubmission
    {
        // Call the provider's API here, once. This one is always down, after a request that may have arrived.
        throw new SmsException(SmsFailure::Unconfirmed, 'Acme did not answer.', 'acme', idempotent: $message->idempotencyKey !== null);
    }
}
```

<!-- example: examples/guides/sms.php#register -->
```php
$services->singleton(SmsProviderInterface::class, AcmeSms::class, key: 'acme');   // then sms.provider: 'acme'
```

- Ask the provider once, and throw `Unconfirmed` whenever it is unclear
  whether the SMS was accepted.
- Pass `idempotent: true` only if the provider recognises a repeated message.
- Keep numbers, texts and credentials out of exception messages, and mark
  the parameters that hold them `#[\SensitiveParameter]`.
- Also implement `ReadsCallbacks` or `ReadsStatus` when the provider can report
  delivery.

### Testing SMS

With `sms.provider: memory`, nothing is sent and `SmsRecorder` keeps the
messages:

```php
$recorder = $this->service(SmsRecorder::class);
$this->assertCount(1, $recorder->sent(fn (SmsMessage $m): bool => $m->to === '+243810000000'));
```

Reference: the [communication README](https://github.com/mjnable/zana-communication).

## New in 2.46: mail classes in their own namespace

The mail classes moved to `Zana\Communication\Mail`, beside `Sms` and
`Newsletter`: `Address`, `MailDsnCheck`, `Mailer`, `MailerInterface`,
`MailException`, `MailRecorder`, `MailRules` and `Message`.

```php
use Zana\Communication\Message;        // before 2.46; deprecated, removed in 3.0
use Zana\Communication\Mail\Message;   // since 2.46
```

- **Existing code works unchanged until 3.0.** An old name is the same class,
  so type hints, `catch` blocks and serialized messages go on working, and
  the two names can be mixed.
- **Moving is a change of `use` lines**, and nothing else.
- **To replace, decorate or remove the mailer in the container, use its old
  name until 3.0:** `Zana\Communication\MailerInterface` is still the
  service's id. By the new name the build stops with an error, so an override
  is never silently ignored. The same holds for `MailRecorder`, `MailRules`
  and `MailDsnCheck`.
- **Rolling back with queued mail:** a message serialized by 2.46 carries the
  new name, which 2.45 cannot read. Let the queue empty before going back.
