<?php

namespace ACMS\Tests;

use ACMS\Api;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * Wires the Api to a mocked Guzzle handler so tests never reach the real Accredible API.
 */
abstract class ApiTestCase extends TestCase {

    const API_KEY = 'test-api-key';

    const ENDPOINT = 'https://api.accredible.com/v1/';

    protected Api $api;

    protected MockHandler $mock;

    protected array $history = [];

    protected function setUp(): void {
        $this->api = $this->createApi();
    }

    protected function createApi($test = null): Api {
        $this->mock = new MockHandler();
        $stack = HandlerStack::create($this->mock);
        $stack->push(Middleware::history($this->history));

        return new Api(self::API_KEY, $test, new Client(['handler' => $stack]));
    }

    /**
     * Queue a JSON response for the next request.
     */
    protected function queueResponse(array $body, int $status = 200): void {
        $this->mock->append(new Response($status, ['Content-Type' => 'application/json'], json_encode($body)));
    }

    protected function lastRequest(): RequestInterface {
        $this->assertNotEmpty($this->history, 'No request was sent.');

        return $this->history[array_key_last($this->history)]['request'];
    }

    protected function lastRequestJson(): array {
        return json_decode((string) $this->lastRequest()->getBody(), true);
    }

    /**
     * Assert the last request used the given method and URI and was authenticated with the API key.
     */
    protected function assertRequest(string $method, string $uri): void {
        $request = $this->lastRequest();

        $this->assertSame($method, $request->getMethod());
        $this->assertSame($uri, (string) $request->getUri());
        $this->assertSame('Token token="' . self::API_KEY . '"', $request->getHeaderLine('Authorization'));
    }
}
