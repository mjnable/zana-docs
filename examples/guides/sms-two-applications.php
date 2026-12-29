<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Zana\Communication\CommunicationServiceProvider;
use Zana\Communication\Sms\SmsMessage;
use Zana\Communication\Sms\SmsSenderInterface;
use Zana\Container\Contracts\ServiceCollectionInterface;
use Zana\Core\Application;

// region: shared
/** The same class in both applications: it names no provider. */
final readonly class OrderNotifier
{
    public function __construct(private SmsSenderInterface $sms)
    {
    }

    public function ready(string $phone, string $order): string
    {
        return $this->sms->send(new SmsMessage($phone, "Your order {$order} is ready.", idempotencyKey: "{$order}-ready"))->provider;
    }
}
// endregion: shared

/** Answers as each provider's documentation says, and sends nothing. */
final class SimulatedProviders implements ClientInterface
{
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        echo '  ', $request->getUri()->getHost(), ' <- ', $request->getHeaderLine('Authorization'), "\n";

        return $request->getUri()->getHost() === 'api.coussema.com'
            ? new Response(202, [], '{"status":"accepted","message":{"id":"m-1"}}')
            : new Response(201, [], '{"id":1,"status":"sent"}');
    }
}

$application = static function (string $name, array $sms): void {
    $notifier = Application::configure(sys_get_temp_dir() . '/zana-docs-sms-' . $name)
        ->withEnvironment('testing')
        ->withConfiguration(['sms' => $sms])
        ->withProviders(CommunicationServiceProvider::class)
        ->withServices(static function (ServiceCollectionInterface $services): void {
            $services->singleton(ClientInterface::class, SimulatedProviders::class);
            $services->singleton(OrderNotifier::class);
        })
        ->build()
        ->container()
        ->get(OrderNotifier::class);
    assert($notifier instanceof OrderNotifier);

    echo "Application {$name}\n";
    $provider = $notifier->ready('+243810000000', 'order-1042');
    echo '  accepted by ', $provider, "\n";
};

// What each application's own config/sms.php and .env hold.
$application('A', ['provider' => 'plexisms', 'sender' => 'ShopA', 'providers' => ['plexisms' => ['token' => 'token-of-account-A']]]);
$application('B', ['provider' => 'coussema', 'sender' => 'ShopB', 'providers' => ['coussema' => ['api_key' => 'key-of-account-B']]]);
