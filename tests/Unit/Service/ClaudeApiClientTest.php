<?php

namespace CodeReview\Tests\Unit\Service;

use CodeReview\Exception\ClaudeApiConnectionException;
use CodeReview\Exception\ClaudeApiResponseException;
use CodeReview\Service\ClaudeApiClient;
use CodeReview\Service\ClaudeApiConfig;
use CodeReview\Service\ClaudeResponseParser;
use CodeReview\Service\ReviewPromptBuilder;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Log\LoggerInterface;

class ClaudeApiClientTest extends TestCase
{
    private Client $httpClient;
    private ClaudeApiConfig $config;
    private ReviewPromptBuilder $promptBuilder;
    private ClaudeResponseParser $responseParser;
    private LoggerInterface $logger;
    private ClaudeApiClient $client;

    protected function setUp(): void
    {
        $this->httpClient = $this->createMock(Client::class);
        $this->config = new ClaudeApiConfig(
            apiKey: 'test-api-key',
            model: 'claude-sonnet-4-5-20250929',
            maxTokens: 4096,
            temperature: 0.3,
            timeout: 60
        );
        $this->promptBuilder = new ReviewPromptBuilder();
        $this->responseParser = new ClaudeResponseParser();
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->client = new ClaudeApiClient(
            httpClient: $this->httpClient,
            config: $this->config,
            promptBuilder: $this->promptBuilder,
            responseParser: $this->responseParser,
            logger: $this->logger
        );
    }

    public function testReviewCodeSuccess(): void
    {
        $filePath = 'src/Example.php';
        $code = '<?php echo "Hello";';
        $guidelines = [
            ['title' => 'PSR-12', 'content' => 'Follow PSR-12 coding standards'],
        ];

        $responseBody = [
            'content' => [
                ['text' => '```json
                {
                    "summary": "Good code",
                    "issues": [],
                    "positive_points": ["Clean code"],
                    "overall_score": 95
                }
                ```'],
            ],
        ];

        $stream = $this->createMock(StreamInterface::class);
        $stream->method('getContents')
            ->willReturn(json_encode($responseBody));

        $response = $this->createMock(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        $this->httpClient
            ->expects($this->once())
            ->method('post')
            ->with(
                'messages',
                $this->callback(function ($options) {
                    return isset($options['json'])
                        && $options['json']['model'] === 'claude-sonnet-4-5-20250929'
                        && $options['json']['max_tokens'] === 4096
                        && $options['json']['temperature'] === 0.3;
                })
            )
            ->willReturn($response);

        $result = $this->client->reviewCode($filePath, $code, $guidelines);

        $this->assertIsArray($result);
        $this->assertEquals('Good code', $result['summary']);
        $this->assertEquals([], $result['issues']);
        $this->assertEquals(['Clean code'], $result['positive_points']);
        $this->assertEquals(95, $result['overall_score']);
    }

    public function testReviewCodeWithGuzzleException(): void
    {
        $filePath = 'src/Example.php';
        $code = '<?php echo "Hello";';
        $guidelines = [
            ['title' => 'PSR-12', 'content' => 'Follow PSR-12 coding standards'],
        ];

        $request = $this->createMock(\Psr\Http\Message\RequestInterface::class);
        $response = $this->createMock(\Psr\Http\Message\ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(500);

        $exception = new RequestException(
            'Server error',
            $request,
            $response
        );

        $this->httpClient
            ->expects($this->once())
            ->method('post')
            ->willThrowException($exception);

        $this->logger
            ->expects($this->once())
            ->method('error')
            ->with(
                'Claude API request failed',
                $this->callback(function ($context) use ($filePath) {
                    return $context['file_path'] === $filePath
                        && $context['status_code'] === 500
                        && isset($context['error']);
                })
            );

        $this->expectException(ClaudeApiConnectionException::class);
        $this->expectExceptionMessage('Claude API request failed with status 500');

        $this->client->reviewCode($filePath, $code, $guidelines);
    }

    public function testReviewCodeWithInvalidJsonResponse(): void
    {
        $filePath = 'src/Example.php';
        $code = '<?php echo "Hello";';
        $guidelines = [
            ['title' => 'PSR-12', 'content' => 'Follow PSR-12 coding standards'],
        ];

        $stream = $this->createMock(StreamInterface::class);
        $stream->method('getContents')
            ->willReturn('invalid json');

        $response = $this->createMock(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        $this->httpClient
            ->expects($this->once())
            ->method('post')
            ->willReturn($response);

        $this->expectException(ClaudeApiResponseException::class);
        $this->expectExceptionMessage('Failed to decode Claude API response');

        $this->client->reviewCode($filePath, $code, $guidelines);
    }

    public function testReviewCodeLogsStartAndCompletion(): void
    {
        $filePath = 'src/Example.php';
        $code = '<?php echo "Hello";';
        $guidelines = [
            ['title' => 'PSR-12', 'content' => 'Follow PSR-12 coding standards'],
        ];

        $responseBody = [
            'content' => [
                ['text' => '```json
                {
                    "summary": "Good code",
                    "issues": [],
                    "positive_points": [],
                    "overall_score": 90
                }
                ```'],
            ],
        ];

        $stream = $this->createMock(StreamInterface::class);
        $stream->method('getContents')
            ->willReturn(json_encode($responseBody));

        $response = $this->createMock(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        $this->httpClient
            ->method('post')
            ->willReturn($response);

        $infoCalls = [];
        $this->logger
            ->expects($this->exactly(2))
            ->method('info')
            ->willReturnCallback(function ($message, $context) use (&$infoCalls) {
                $infoCalls[] = ['message' => $message, 'context' => $context];
            });

        $this->client->reviewCode($filePath, $code, $guidelines);

        $this->assertEquals('Starting code review', $infoCalls[0]['message']);
        $this->assertEquals($filePath, $infoCalls[0]['context']['file_path']);
        $this->assertEquals('Code review completed successfully', $infoCalls[1]['message']);
        $this->assertEquals($filePath, $infoCalls[1]['context']['file_path']);
        $this->assertEquals(90, $infoCalls[1]['context']['overall_score']);
    }
}
