<?php

namespace Tests\Feature;

use RuntimeException;
use Sentry\ClientBuilder;
use Sentry\Event;
use Sentry\ExceptionDataBag;
use Sentry\SentrySdk;
use Sentry\State\HubInterface;
use Tests\TestCase;

class SentryReportingTest extends TestCase
{
    public function test_laravel_reports_exceptions_to_the_sdk(): void
    {
        $original = SentrySdk::getCurrentHub();
        $exception = new RuntimeException('synthetic failure');
        $hub = $this->createMock(HubInterface::class);
        $hub->expects($this->once())->method('captureException')->with($exception);
        SentrySdk::setCurrentHub($hub);

        try {
            report($exception);
        } finally {
            SentrySdk::setCurrentHub($original);
        }
    }

    public function test_error_payload_preserves_exception_type_and_removes_private_data(): void
    {
        $options = app(ClientBuilder::class)->getOptions();
        $this->assertNull($options->getDsn());
        $this->assertFalse($options->shouldSendDefaultPii());
        $event = Event::createEvent()
            ->setRequest(['headers' => ['Authorization' => 'sensitive'], 'data' => ['otp' => 'sensitive']])
            ->setContext('customer', ['phone' => 'sensitive'])
            ->setExtra(['payment' => 'sensitive'])
            ->setExceptions([new ExceptionDataBag(new RuntimeException('sensitive'))]);

        $filtered = ($options->getBeforeSendCallback())($event);

        $this->assertSame([], $filtered->getRequest());
        $this->assertSame([], $filtered->getContexts());
        $this->assertSame([], $filtered->getExtra());
        $this->assertSame(RuntimeException::class, $filtered->getExceptions()[0]->getType());
        $this->assertSame('[Filtered]', $filtered->getExceptions()[0]->getValue());
    }
}
