<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\CompaniesHouse\Service;

use Dvsa\Olcs\CompaniesHouse\Service\Client;
use Dvsa\Olcs\CompaniesHouse\Service\Exception;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\NotFoundException;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\RateLimitException;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\ServiceException;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Http\Response;
use Laminas\Http\Request;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\CompaniesHouse\Service\Client::class)]
final class ClientTest extends MockeryTestCase
{
    public const string COMPANY_NO = '03127414';

    private Client $sut;

    private \Laminas\Http\Client&m\MockInterface $mockHttpClient;
    private Request&m\MockInterface $mockRequest;

    #[\Override]
    public function setUp(): void
    {
        $this->mockRequest = m::mock(\Laminas\Http\Request::class)->makePartial();
        $this->mockRequest->shouldReceive('setMethod')->with('GET')->andReturnSelf();

        $this->mockHttpClient = m::mock(\Laminas\Http\Client::class)
            ->shouldReceive('getRequest')->with()->once()->andReturn($this->mockRequest)
            ->getMock();

        $this->sut = new Client();
        $this->sut->setBaseUri('BASE_URI');
        $this->sut->setHttpClient($this->mockHttpClient);
        $this->sut->setRateLimit(0);
    }

    public function testGetCompanyProfile(): void
    {
        $this->mockRequest
            ->shouldReceive('setUri')->with('BASE_URI/company/03127414')->once()->andReturnSelf();

        $response = new Response();
        $response->setStatusCode(Response::STATUS_CODE_200);
        $response->setContent('{"company_number": "1234"}');

        $this->mockHttpClient->shouldReceive('send')->with()->once()->andReturn($response);

        $this->assertSame(['company_number' => '1234'], $this->sut->getCompanyProfile(self::COMPANY_NO, false));
    }

    public function testGetCompanyProfileFailInvalidJson(): void
    {
        //  expect
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage(Client::ERR_INVALID_JSON);

        //  call
        $response = new Response();
        $response->setStatusCode(Response::STATUS_CODE_200);
        $response->setContent('{"foo":"bar"}');

        $this->mockHttpClient
            ->shouldReceive('send')->with()->once()->andReturn($response);

        $this->sut->getCompanyProfile(self::COMPANY_NO, false);
    }

    public function testGetCompanyProfileWithOfficers(): void
    {
        $this->mockRequest
            ->shouldReceive('setUri')->once()->with('BASE_URI/company/03127414')->andReturnSelf()
            ->shouldReceive('setUri')->once()->with('BASE_URI/company/03127414/officers')->andReturnSelf();

        $companyResponse = new Response();
        $companyResponse->setStatusCode(Response::STATUS_CODE_200);
        $companyResponse->setContent('{"company_number": "bar"}');

        $officersResponse = new Response();
        $officersResponse->setStatusCode(Response::STATUS_CODE_200);
        $officersResponse->setContent('{"items": {"0":{"name":"Bob"}, "1":{"name":"Dave"}}}');

        $this->mockHttpClient
            ->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($this->mockRequest)
            ->shouldReceive('send')->withNoArgs()->twice()->andReturn($companyResponse, $officersResponse);

        $this->assertSame([
            'company_number' => 'bar',
            'officer_summary' => [
                'officers' => [
                    ['name' => 'Bob'],
                    ['name' => 'Dave'],
                ]
            ]
        ], $this->sut->getCompanyProfile(self::COMPANY_NO, true));
    }

    public function testGetActiveOfficersFollowsPagesAndDropsResigned(): void
    {
        $this->mockRequest
            ->shouldReceive('setUri')->once()
            ->with('BASE_URI/company/03127414/officers?items_per_page=100&start_index=0')->andReturnSelf()
            ->shouldReceive('setUri')->once()
            ->with('BASE_URI/company/03127414/officers?items_per_page=100&start_index=2')->andReturnSelf();

        $firstPage = new Response();
        $firstPage->setStatusCode(Response::STATUS_CODE_200);
        $firstPage->setContent(
            '{"total_results": 3, "items": [{"name":"Bob"}, {"name":"Gone", "resigned_on":"2020-01-01"}]}'
        );

        $secondPage = new Response();
        $secondPage->setStatusCode(Response::STATUS_CODE_200);
        $secondPage->setContent('{"total_results": 3, "items": [{"name":"Dave"}]}');

        $this->mockHttpClient
            ->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($this->mockRequest)
            ->shouldReceive('send')->withNoArgs()->twice()->andReturn($firstPage, $secondPage);

        $this->assertSame(
            [['name' => 'Bob'], ['name' => 'Dave']],
            $this->sut->getActiveOfficers(self::COMPANY_NO)
        );
    }

    public function testGetActiveOfficersStopsWhenAPageComesBackEmpty(): void
    {
        $this->mockRequest->shouldReceive('setUri')->twice()->andReturnSelf();

        $firstPage = new Response();
        $firstPage->setStatusCode(Response::STATUS_CODE_200);
        $firstPage->setContent('{"total_results": 9, "items": [{"name":"Bob"}]}');

        $emptyPage = new Response();
        $emptyPage->setStatusCode(Response::STATUS_CODE_200);
        $emptyPage->setContent('{"total_results": 9, "items": []}');

        $this->mockHttpClient
            ->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($this->mockRequest)
            ->shouldReceive('send')->withNoArgs()->twice()->andReturn($firstPage, $emptyPage);

        $this->assertSame([['name' => 'Bob']], $this->sut->getActiveOfficers(self::COMPANY_NO));
    }

    public function testGetActiveOfficersEncodesTheCompanyNumber(): void
    {
        $this->mockRequest->shouldReceive('setUri')->once()
            ->with('BASE_URI/company/OC%2F1%3F2/officers?items_per_page=100&start_index=0')->andReturnSelf();

        $response = new Response();
        $response->setStatusCode(Response::STATUS_CODE_200);
        $response->setContent('{"total_results": 0, "items": []}');

        $this->mockHttpClient->shouldReceive('send')->withNoArgs()->once()->andReturn($response);

        $this->assertSame([], $this->sut->getActiveOfficers('oc/1?2'));
    }

    public function testGetActiveOfficersSinglePage(): void
    {
        $this->mockRequest
            ->shouldReceive('setUri')->once()
            ->with('BASE_URI/company/03127414/officers?items_per_page=100&start_index=0')->andReturnSelf();

        $response = new Response();
        $response->setStatusCode(Response::STATUS_CODE_200);
        $response->setContent('{"total_results": 1, "items": [{"name":"Bob"}]}');

        $this->mockHttpClient->shouldReceive('send')->withNoArgs()->once()->andReturn($response);

        $this->assertSame([['name' => 'Bob']], $this->sut->getActiveOfficers(self::COMPANY_NO));
    }

    public function testGetOfficerAppointments(): void
    {
        $this->mockRequest
            ->shouldReceive('setUri')->once()->with('BASE_URI/officers/abc_-123/appointments')->andReturnSelf();

        $response = new Response();
        $response->setStatusCode(Response::STATUS_CODE_200);
        $response->setContent('{"items": [{"name_elements": {"title": "Mr"}}]}');

        $this->mockHttpClient->shouldReceive('send')->withNoArgs()->once()->andReturn($response);

        $this->assertSame(
            ['items' => [['name_elements' => ['title' => 'Mr']]]],
            $this->sut->getOfficerAppointments('abc_-123')
        );
    }

    public function testSearchDisqualifiedOfficersFollowsPages(): void
    {
        $uri = 'BASE_URI/search/disqualified-officers?q=Jordan+O%27Neil&items_per_page=100&start_index=';

        $this->mockRequest
            ->shouldReceive('setUri')->once()->with($uri . '0')->andReturnSelf()
            ->shouldReceive('setUri')->once()->with($uri . '1')->andReturnSelf();

        $firstPage = new Response();
        $firstPage->setStatusCode(Response::STATUS_CODE_200);
        $firstPage->setContent('{"total_results": 2, "items": [{"title": "Jordan O\'NEIL"}]}');

        $secondPage = new Response();
        $secondPage->setStatusCode(Response::STATUS_CODE_200);
        $secondPage->setContent('{"total_results": 2, "items": [{"title": "Jordan Lee O\'NEIL"}]}');

        $this->mockHttpClient
            ->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($this->mockRequest)
            ->shouldReceive('send')->withNoArgs()->twice()->andReturn($firstPage, $secondPage);

        $this->assertSame(
            [['title' => "Jordan O'NEIL"], ['title' => "Jordan Lee O'NEIL"]],
            $this->sut->searchDisqualifiedOfficers("Jordan O'Neil")
        );
    }

    public function testGetNaturalDisqualification(): void
    {
        $this->mockRequest->shouldReceive('setUri')->once()
            ->with('BASE_URI/disqualified-officers/natural/abc_-123')->andReturnSelf();

        $response = new Response();
        $response->setStatusCode(Response::STATUS_CODE_200);
        $response->setContent('{"surname": "SMITHSON"}');

        $this->mockHttpClient->shouldReceive('send')->withNoArgs()->once()->andReturn($response);

        $this->assertSame(['surname' => 'SMITHSON'], $this->sut->getNaturalDisqualification('abc_-123'));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetCompanyProfileErrorResponse')]
    public function testGetCompanyProfileErrorResponse(mixed $statusCode, mixed $content, mixed $errClass, mixed $errMsg): void
    {
        //  expect
        $this->expectException($errClass);

        //  call
        $this->mockRequest->shouldReceive('setUri')->once()->with('BASE_URI/company/03127414')->andReturnSelf();

        $companyResponse = new Response();
        $companyResponse->setStatusCode($statusCode);
        $companyResponse->setContent($content);

        $this->mockHttpClient
            ->expects('send')->withNoArgs()
            ->andReturn($companyResponse);

        $this->sut->getCompanyProfile(self::COMPANY_NO);
    }

    public static function dpTestGetCompanyProfileErrorResponse(): \Iterator
    {
        yield [
            'statusCode' => Response::STATUS_CODE_404,
            'content' => '{"errors": [{"error": "not found"}]}',
            'errClass' => ServiceException::class,
            'errMsg' => Client::ERR_SERVICE_NOT_RESPOND,
        ];
        yield [
            'statusCode' => Response::STATUS_CODE_404,
            'content' => '{"errors": [{"error": "' . Client::ERR_KEY_COMPANY_PROFILE_NOT_FOUND . '"}]}',
            'errClass' => NotFoundException::class,
            'errMsg' => Client::ERR_COMPANY_PROFILE_NOT_FOUND,
        ];
        yield [
            'statusCode' => Response::STATUS_CODE_429,
            'content' => '',
            'errClass' => RateLimitException::class,
            'errMsg' => Client::ERR_RATE_LIMIT_EXCEED,
        ];
        yield [
            'statusCode' => Response::STATUS_CODE_500,
            'content' => '{"body": "test"}',
            'errClass' => ServiceException::class,
            'errMsg' => '{"body": "test"}',
        ];
        yield [
            'statusCode' => Response::STATUS_CODE_200,
            'content' => 'non-json content',
            'errClass' => ServiceException::class,
            'errMsg' => Client::ERR_INVALID_JSON,
        ];
        yield [
            'statusCode' => Response::STATUS_CODE_404,
            'content' => '{"errors":[{"type":"ch:service","error":"company-profile-not-found"}]}',
            'errClass' => NotFoundException::class,
            'errMsg' => Client::ERR_COMPANY_PROFILE_NOT_FOUND,
        ];
    }
}
