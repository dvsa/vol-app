<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Document;

use Aws\Result;
use Aws\S3\Exception\S3Exception;
use Aws\S3\S3Client;
use Aws\Sfn\SfnClient;
use Dvsa\Olcs\Api\Domain\Command\Document\StoreDocumentAnalysisResult as Cmd;
use Dvsa\Olcs\Api\Domain\CommandHandler\Document\StoreDocumentAnalysisResult;
use Dvsa\Olcs\Api\Domain\CommandHandlerManager;
use Dvsa\Olcs\Api\Domain\Exception\RuntimeException;
use Dvsa\Olcs\Api\Domain\QueryHandlerManager;
use Dvsa\Olcs\Api\Domain\Repository\DocumentAnalysis as DocumentAnalysisRepo;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Doc\DocumentAnalysis as Entity;
use Dvsa\Olcs\Api\Rbac\IdentityProviderInterface;
use Dvsa\Olcs\Api\Service\Idp\AnalysisResultNormaliser\AnalysisResultNormaliser;
use Dvsa\Olcs\Api\Service\Idp\AnalysisResultNormaliser\NormalisedResult;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Mockery as m;

final class StoreDocumentAnalysisResultTest extends TestCase
{
    private const TOKEN_STRING  = '018f1234-5678-7000-8000-000000000001';
    private const EXECUTION_ARN = 'arn:aws:states:eu-west-1:123456789:execution:test-state-machine:abc-123';
    private const BUCKET        = 'test-analysis-output-bucket';
    private const KEY           = 'some/key/analysis/result.json';

    private m\MockInterface $analysisRepo;
    private m\MockInterface $sfnClient;
    private m\MockInterface $s3Client;
    private m\MockInterface $normaliser;
    private StoreDocumentAnalysisResult $sut;

    protected function tearDown(): void
    {
        m::close();
    }

    #[\Override]
    public function setUp(): void
    {
        $this->analysisRepo = m::mock(DocumentAnalysisRepo::class);
        $this->sfnClient    = m::mock(SfnClient::class);
        $this->s3Client     = m::mock(S3Client::class);

        // Most tests are about the pipeline plumbing, not the payload, so by default the
        // normaliser finds nothing to normalise. Tests that care set their own expectation.
        $this->normaliser = m::mock(AnalysisResultNormaliser::class);
        $this->normaliser->allows('normalise')->andReturnNull()->byDefault();

        $repoManager = m::mock(\Dvsa\Olcs\Api\Domain\RepositoryServiceManager::class);
        $repoManager->shouldReceive('get')->with(DocumentAnalysisRepo::class)->andReturn($this->analysisRepo);

        $container = m::mock(ContainerInterface::class);
        $container->expects('get')->with('RepositoryServiceManager')->andReturn($repoManager);
        $container->expects('get')->with('CommandHandlerManager')->andReturn(m::mock(CommandHandlerManager::class));
        $container->expects('get')->with('QueryHandlerManager')->andReturn(m::mock(QueryHandlerManager::class));
        $container->expects('get')->with(IdentityProviderInterface::class)->andReturn(m::mock(IdentityProviderInterface::class));

        $sut = new StoreDocumentAnalysisResult($this->sfnClient, $this->s3Client, $this->normaliser);
        $this->sut = $sut->__invoke($container, null);
    }

    private function makeAnalysis(int $id = 1): m\MockInterface
    {
        $application = m::mock(Application::class);
        $application->expects('getId')->withNoArgs()->andReturn(100);

        $analysis = m::mock(Entity::class);
        $analysis->expects('getId')->withNoArgs()->andReturn($id);
        $analysis->expects('getApplication')->withNoArgs()->andReturn($application);

        return $analysis;
    }

    private function makeExecutionOutput(string $bucket = self::BUCKET, string $key = self::KEY): string
    {
        return json_encode([
            'config' => ['outputBucket' => $bucket],
            'analysisResult' => ['smOutput' => ['status' => 'SUCCEEDED', 'analysisResultKey' => $key]],
        ]);
    }

    /**
     * The analysis report is stored verbatim, metadata included, so the result column is an
     * exact copy of what the pipeline produced; the normalised payload is stored beside it.
     */
    public function testSuccessfulProcessingStoresTheReportVerbatimWithItsNormalisedForm(): void
    {
        $analysis = $this->makeAnalysis(1);

        $this->analysisRepo->shouldReceive('fetchByToken')->once()->andReturn($analysis);

        $this->sfnClient->shouldAllowMockingMethod('describeExecution')->shouldReceive('describeExecution')
            ->with(['executionArn' => self::EXECUTION_ARN])
            ->once()
            ->andReturn(new Result(['output' => $this->makeExecutionOutput()]));

        $resultPayload = [
            'metadata' => ['bucket' => self::BUCKET, 'executionId' => self::EXECUTION_ARN, 'classification' => 'BANK_STATEMENT'],
            'applicantProfile' => ['organisation_name' => 'Test Organisation Ltd'],
            'analysis' => ['checks' => ['passed' => true]],
        ];

        $this->s3Client->shouldAllowMockingMethod('getObject')->shouldReceive('getObject')
            ->with(['Bucket' => self::BUCKET, 'Key' => self::KEY])
            ->once()
            ->andReturn(new Result(['Body' => json_encode($resultPayload)]));

        $normalised = NormalisedResult::fromRows(['bank' => ['flag' => null, 'remark' => null, 'value' => 'Example Bank', 'checks' => []]]);

        $this->normaliser->expects('normalise')->with($resultPayload)->andReturn($normalised);

        // The column holds the array form, at the current version.
        $this->analysisRepo->shouldReceive('recordSuccess')
            ->once()
            ->with(1, $resultPayload, $normalised->toArray())
            ->andReturn(1);

        $result = $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => self::EXECUTION_ARN,
        ]));

        $this->assertStringContainsString('stored successfully', implode(' ', $result->getMessages()));
    }

    /**
     * Nothing validates the report's shape, so one the normaliser cannot read is still a
     * successful analysis: the raw result is kept and the normalised column is left null.
     */
    public function testAResultThatCannotBeNormalisedIsStillStoredAsSuccess(): void
    {
        $analysis = $this->makeAnalysis(1);

        $this->analysisRepo->shouldReceive('fetchByToken')->once()->andReturn($analysis);

        $this->sfnClient->shouldAllowMockingMethod('describeExecution')->shouldReceive('describeExecution')
            ->with(['executionArn' => 'arn:aws:states:eu-west-1:123456789:execution:test-state-machine:abc-123'])
            ->once()
            ->andReturn(new Result(['output' => $this->makeExecutionOutput()]));

        $resultPayload = ['checks' => ['passed' => true]];

        $this->s3Client->shouldAllowMockingMethod('getObject')->shouldReceive('getObject')
            ->with(['Bucket' => 'test-analysis-output-bucket', 'Key' => 'some/key/analysis/result.json'])
            ->once()
            ->andReturn(new Result(['Body' => json_encode($resultPayload)]));

        $this->normaliser->expects('normalise')->with($resultPayload)->andReturnNull();

        $this->analysisRepo->shouldReceive('recordSuccess')
            ->once()
            ->with(1, $resultPayload, null)
            ->andReturn(1);

        $result = $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => self::EXECUTION_ARN,
        ]));

        $this->assertStringContainsString('stored successfully', implode(' ', $result->getMessages()));
    }

    public function testResolvesS3LocationFromRealOrchestratorOutputShape(): void
    {
        $analysis = $this->makeAnalysis(1);
        $this->analysisRepo->shouldReceive('fetchByToken')->once()->andReturn($analysis);

        $orchestratorOutput = [
            'bucket' => 'test-source-document-bucket',
            'key' => 'some/document/path/source-document.pdf',
            'analysisToken' => self::TOKEN_STRING,
            'applicationId' => 100200,
            'config' => ['outputBucket' => self::BUCKET],
            'analysisInput' => ['bucket' => 'test-source-document-bucket', 'key' => 'irrelevant.pdf'],
            'analysisResult' => ['smOutput' => ['status' => 'SUCCEEDED', 'analysisResultKey' => self::KEY]],
        ];

        $this->sfnClient->shouldAllowMockingMethod('describeExecution')->shouldReceive('describeExecution')
            ->with(['executionArn' => self::EXECUTION_ARN])
            ->once()
            ->andReturn(new Result(['output' => json_encode($orchestratorOutput)]));

        $this->s3Client->shouldAllowMockingMethod('getObject')->shouldReceive('getObject')
            ->with(['Bucket' => self::BUCKET, 'Key' => self::KEY])
            ->once()
            ->andReturn(new Result(['Body' => json_encode(['metadata' => [], 'analysis' => []])]));

        $this->analysisRepo->shouldReceive('recordSuccess')
            ->with(1, ['metadata' => [], 'analysis' => []], null)->once()->andReturn(1);

        $result = $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => self::EXECUTION_ARN,
        ]));

        $this->assertStringContainsString('stored successfully', implode(' ', $result->getMessages()));
    }

    public function testAlreadyTerminalIsANoOp(): void
    {
        $analysis = $this->makeAnalysis(1);

        $this->analysisRepo->shouldReceive('fetchByToken')->once()->andReturn($analysis);

        $this->sfnClient->shouldAllowMockingMethod('describeExecution')->shouldReceive('describeExecution')
            ->with(['executionArn' => 'arn:aws:states:eu-west-1:123456789:execution:test-state-machine:abc-123'])
            ->once()
            ->andReturn(new Result(['output' => $this->makeExecutionOutput()]));

        $this->s3Client->shouldAllowMockingMethod('getObject')->shouldReceive('getObject')
            ->with(['Bucket' => 'test-analysis-output-bucket', 'Key' => 'some/key/analysis/result.json'])
            ->once()
            ->andReturn(new Result(['Body' => '{"ok":true}']));

        // 0 rows affected = already terminal
        $this->analysisRepo->shouldReceive('recordSuccess')->with(1, ['ok' => true], null)->once()->andReturn(0);

        $result = $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => self::EXECUTION_ARN,
        ]));

        $this->assertStringContainsString('no-op', implode(' ', $result->getMessages()));
    }

    public function testMissingAnalysisThrowsRuntimeException(): void
    {
        $this->analysisRepo->shouldReceive('fetchByToken')->once()->andReturnNull();

        $this->expectException(RuntimeException::class);

        $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => self::EXECUTION_ARN,
        ]));
    }

    public function testInvalidJsonInS3TransitionsToErrorAndThrowsRuntimeException(): void
    {
        $analysis = $this->makeAnalysis(1);
        $this->analysisRepo->shouldReceive('fetchByToken')->once()->andReturn($analysis);

        $this->sfnClient->shouldAllowMockingMethod('describeExecution')->shouldReceive('describeExecution')
            ->with(['executionArn' => 'arn:aws:states:eu-west-1:123456789:execution:test-state-machine:abc-123'])
            ->once()
            ->andReturn(new Result(['output' => $this->makeExecutionOutput()]));

        $this->s3Client->shouldAllowMockingMethod('getObject')->shouldReceive('getObject')
            ->with(['Bucket' => 'test-analysis-output-bucket', 'Key' => 'some/key/analysis/result.json'])
            ->once()
            ->andReturn(new Result(['Body' => 'not json at all']));

        $this->analysisRepo->shouldReceive('recordError')
            ->once()
            ->withArgs(fn(int $id, string $detail) => $id === 1 && str_contains($detail, 'JSON'))
            ->andReturn(1);

        $this->expectException(RuntimeException::class);

        $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => self::EXECUTION_ARN,
        ]));
    }

    public function testMissingS3ObjectThrowsRuntimeException(): void
    {
        $analysis = $this->makeAnalysis(1);
        $this->analysisRepo->shouldReceive('fetchByToken')->once()->andReturn($analysis);

        $this->sfnClient->shouldAllowMockingMethod('describeExecution')->shouldReceive('describeExecution')
            ->with(['executionArn' => 'arn:aws:states:eu-west-1:123456789:execution:test-state-machine:abc-123'])
            ->once()
            ->andReturn(new Result(['output' => $this->makeExecutionOutput()]));

        $s3Exception = $this->makeS3Exception('NoSuchKey');

        $this->s3Client->shouldAllowMockingMethod('getObject')->shouldReceive('getObject')
            ->with(['Bucket' => 'test-analysis-output-bucket', 'Key' => 'some/key/analysis/result.json'])->once()->andThrow($s3Exception);

        $this->expectException(RuntimeException::class);

        $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => self::EXECUTION_ARN,
        ]));
    }

    public function testTransientS3FailurePropagatesForRetry(): void
    {
        $analysis = $this->makeAnalysis(1);
        $this->analysisRepo->shouldReceive('fetchByToken')->once()->andReturn($analysis);

        $this->sfnClient->shouldAllowMockingMethod('describeExecution')->shouldReceive('describeExecution')
            ->with(['executionArn' => 'arn:aws:states:eu-west-1:123456789:execution:test-state-machine:abc-123'])
            ->once()
            ->andReturn(new Result(['output' => $this->makeExecutionOutput()]));

        $s3Exception = $this->makeS3Exception('ServiceUnavailable');

        $this->s3Client->shouldAllowMockingMethod('getObject')->shouldReceive('getObject')
            ->with(['Bucket' => 'test-analysis-output-bucket', 'Key' => 'some/key/analysis/result.json'])->once()->andThrow($s3Exception);

        $this->expectException(S3Exception::class);

        $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => self::EXECUTION_ARN,
        ]));
    }

    public function testMissingBucketInExecutionOutputThrowsRuntimeException(): void
    {
        $analysis = $this->makeAnalysis(1);
        $this->analysisRepo->shouldReceive('fetchByToken')->once()->andReturn($analysis);

        $this->sfnClient->shouldAllowMockingMethod('describeExecution')->shouldReceive('describeExecution')
            ->with(['executionArn' => 'arn:aws:states:eu-west-1:123456789:execution:test-state-machine:abc-123'])
            ->once()
            ->andReturn(new Result(['output' => json_encode([
                'analysisResult' => ['smOutput' => ['analysisResultKey' => 'only-key']],
            ])]));

        $this->expectException(RuntimeException::class);

        $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => self::EXECUTION_ARN,
        ]));
    }

    public function testEmptyTokenThrowsRuntimeException(): void
    {
        $this->expectException(RuntimeException::class);

        $this->sut->handleCommand(Cmd::create([
            'analysisToken' => '',
            'executionArn'  => self::EXECUTION_ARN,
        ]));
    }

    public function testInvalidTokenFormatThrowsRuntimeException(): void
    {
        $this->expectException(RuntimeException::class);

        $this->sut->handleCommand(Cmd::create([
            'analysisToken' => 'not-a-uuid',
            'executionArn'  => self::EXECUTION_ARN,
        ]));
    }

    public function testTokenValidUuidButNotVersion7ThrowsRuntimeException(): void
    {
        $this->expectException(RuntimeException::class);

        $this->sut->handleCommand(Cmd::create([
            'analysisToken' => '018f1234-5678-4000-8000-000000000001',
            'executionArn'  => self::EXECUTION_ARN,
        ]));
    }

    public function testMalformedExecutionArnThrowsRuntimeException(): void
    {
        $this->expectException(RuntimeException::class);

        $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => 'not-an-arn',
        ]));
    }

    public function testExecutionArnForWrongServiceThrowsRuntimeException(): void
    {
        $this->expectException(RuntimeException::class);

        $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => 'arn:aws:s3:::some-bucket',
        ]));
    }

    public function testRecordSuccessIssuesSingleUpdateWithPendingCondition(): void
    {
        // Confirm the repo method is called exactly once with WHERE status = PENDING.
        $analysis = $this->makeAnalysis(5);
        $this->analysisRepo->shouldReceive('fetchByToken')->once()->andReturn($analysis);

        $this->sfnClient->shouldAllowMockingMethod('describeExecution')->shouldReceive('describeExecution')
            ->with(['executionArn' => 'arn:aws:states:eu-west-1:123456789:execution:test-state-machine:abc-123'])
            ->once()
            ->andReturn(new Result(['output' => $this->makeExecutionOutput()]));

        $this->s3Client->shouldAllowMockingMethod('getObject')->shouldReceive('getObject')
            ->with(['Bucket' => 'test-analysis-output-bucket', 'Key' => 'some/key/analysis/result.json'])
            ->once()
            ->andReturn(new Result(['Body' => '{}']));

        $this->analysisRepo->shouldReceive('recordSuccess')
            ->once()
            ->with(5, [], m::any())
            ->andReturn(1);

        $result = $this->sut->handleCommand(Cmd::create([
            'analysisToken' => self::TOKEN_STRING,
            'executionArn'  => self::EXECUTION_ARN,
        ]));

        $this->assertNotEmpty($result->getMessages());
    }

    private function makeS3Exception(string $errorCode): S3Exception
    {
        $command = m::mock(\Aws\CommandInterface::class);

        return new S3Exception(
            $errorCode,
            $command,
            ['code' => $errorCode]
        );
    }
}
