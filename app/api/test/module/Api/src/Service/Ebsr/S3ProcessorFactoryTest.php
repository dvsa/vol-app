<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Ebsr;

use Dvsa\Olcs\Api\Service\Ebsr\S3Processor;
use Dvsa\Olcs\Api\Service\Ebsr\S3ProcessorFactory;
use Mockery as m;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @property S3ProcessorFactory $sut
 */
final class S3ProcessorFactoryTest extends m\Adapter\Phpunit\MockeryTestCase
{
    private S3ProcessorFactory $sut;

    public function setUp(): void
    {
        $this->sut = new S3ProcessorFactory();
        parent::setUp();
    }

    /**
     * In its own process: the overload mock replaces \Aws\Sts\StsClient for the rest of the process, and
     * cannot be created at all once any earlier test has loaded the real class.
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testInvoke(): void
    {
        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with('config')->andReturn([
            'ebsr' => ['input_s3_bucket' => "test",'txc_consumer_role_arn' => 'test-arn-role-123456789'],
            'awsOptions' => ['region' => 'test']
        ]);

        $stsAssumeRoleResult = new \Aws\Result();
        $stsAssumeRoleResult['Credentials'] = [
            'AccessKeyId' => 'access_key_id',
            'SecretAccessKey' => 'secret_access_key',
            'SessionToken' => 'session_token',
        ];

        m::mock('overload:\Aws\Sts\StsClient')->shouldAllowMockingMethod('AssumeRole')->expects('AssumeRole')
            ->with(['RoleArn' => 'test-arn-role-123456789', 'RoleSessionName' => 'TransXChangeS3Session'])->andReturn($stsAssumeRoleResult);

        $this->sut->__invoke($mockSl, S3Processor::class);
    }
}
