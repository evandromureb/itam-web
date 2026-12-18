<?php

namespace Tests;

use App\Support\FailClosedUncompromisedVerifier;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Timebox;

abstract class TestCase extends BaseTestCase
{
    /**
     * Response returned by the faked Have I Been Pwned API. Null means "not compromised".
     */
    protected ?PromiseInterface $pwnedPasswordsResponse = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.timebox_duration' => 0]);

        Http::preventStrayRequests();
        Http::fake([
            FailClosedUncompromisedVerifier::ENDPOINT.'*' => fn (): PromiseInterface => $this->pwnedPasswordsResponse ?? Http::response(''),
        ]);

        $this->app->instance(Timebox::class, new class extends Timebox
        {
            protected function usleep(int $microseconds): void {}
        });
    }

    protected function fakePwnedPasswordsResponse(PromiseInterface $response): void
    {
        $this->pwnedPasswordsResponse = $response;
    }
}
