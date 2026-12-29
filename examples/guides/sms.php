<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Zana\Communication\CommunicationServiceProvider;
use Zana\Communication\Sms\DeliveryStatus;
use Zana\Communication\Sms\SmsException;
use Zana\Communication\Sms\SmsFailure;
use Zana\Communication\Sms\SmsMessage;
use Zana\Communication\Sms\SmsProviderInterface;
use Zana\Communication\Sms\SmsRecorder;
use Zana\Communication\Sms\SmsSenderInterface;
use Zana\Communication\Sms\SmsSubmission;
use Zana\Container\Contracts\ServiceCollectionInterface;
use Zana\Core\Application;

// region: provider
final class AcmeSms implements SmsProviderInterface
{
    public function submit(#[\SensitiveParameter] SmsMessage $message): SmsSubmission
    {
        // Call the provider's API here, once. This one is always down, after a request that may have arrived.
        throw new SmsException(SmsFailure::Unconfirmed, 'Acme did not answer.', 'acme', idempotent: $message->idempotencyKey !== null);
    }
}
// endregion: provider

$application = static fn (string $provider): SmsSenderInterface => Application::configure(sys_get_temp_dir() . '/zana-docs-sms')
    ->withEnvironment('testing')
    ->withConfiguration(['sms.provider' => $provider, 'sms.sender' => 'MyShop'])
    ->withProviders(CommunicationServiceProvider::class)
    ->withServices(static function (ServiceCollectionInterface $services): void {
        // region: register
        $services->singleton(SmsProviderInterface::class, AcmeSms::class, key: 'acme');   // then sms.provider: 'acme'
        // endregion: register
    })
    ->build()
    ->container()
    ->get(SmsSenderInterface::class);

$sms = $application(SmsRecorder::PROVIDER);
// region: send
$submission = $sms->send(new SmsMessage(
    to: '+243810000000',
    text: 'Your order 1042 is ready.',
    reference: 'order-1042',
    idempotencyKey: 'order-1042-ready',   // new for each SMS, kept for its retries
));

echo $submission->messageId, ': ', $submission->status->value, "\n";   // keep the id: delivery reports name it
echo $submission->status === DeliveryStatus::Delivered ? 'delivered' : 'accepted, not delivered yet', "\n";
// endregion: send

$sms = $application('acme');
// region: errors
try {
    $sms->send(new SmsMessage('+243810000000', 'Your order 1042 is ready.', idempotencyKey: 'order-1042-ready'));
} catch (SmsException $e) {
    echo $e->failure->value, ': ', $e->getMessage(), "\n";
    echo 'Same provider, same key, again: ', $e->safeToRetry ? 'safe' : 'may send it twice', "\n";
    echo 'Another provider: ', $e->mayHaveBeenSent ? 'may send it twice' : 'safe', "\n";
}
// endregion: errors
