<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command;

use Dvsa\Olcs\Transfer\Command\Application;
use Dvsa\Olcs\Transfer\Command\Licence;
use Dvsa\Olcs\Transfer\Command\OrganisationPerson;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;
use Laminas\Filter\FilterPluginManager;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Validator\ValidatorPluginManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PeopleDateOfBirthValidationTest extends TestCase
{
    #[DataProvider('commands')]
    public function testPeopleCommandsValidateBirthDate(string $commandClass, array $data, bool $nested): void
    {
        $today = new \DateTimeImmutable('now', new \DateTimeZone('Europe/London'));
        $cases = [
            [$today->modify('+1 day')->format('Y-m-d'), false, 'inFuture'],
            ['2099-01-01', false, 'inFuture'],
            ['2023-02-29', false, 'dateInvalidDate'],
            ['not-a-date', false, 'dateInvalidDate'],
            [$today->format('Y-m-d'), true, null],
            ['1990-01-01', true, null],
            ['', true, null],
            [null, true, null],
        ];

        $builder = new AnnotationBuilder();
        $serviceManager = new ServiceManager();
        $builder->setFilterManager(new FilterPluginManager($serviceManager));
        $builder->setValidatorManager(new ValidatorPluginManager($serviceManager));

        foreach ($cases as [$birthDate, $valid, $error]) {
            $input = $data;
            if ($nested) {
                $input['person']['birthDate'] = $birthDate;
            } else {
                $input['birthDate'] = $birthDate;
            }

            $container = $builder->createCommand($commandClass::create($input));
            self::assertSame($valid, $container->isValid(), sprintf('Birth date: %s', var_export($birthDate, true)));
            if ($error !== null) {
                $messages = $container->getMessages();
                if ($nested) {
                    $messages = $messages['person'];
                }
                self::assertArrayHasKey('birthDate', $messages);
                self::assertArrayHasKey($error, $messages['birthDate']);
            }
        }
    }

    public static function commands(): array
    {
        $people = ['id' => 1, 'forename' => 'Jane', 'familyName' => 'Smith'];
        $updatePeople = $people + ['person' => 2, 'version' => 1];
        $person = ['forename' => 'Jane', 'familyName' => 'Smith'];

        return [
            'application create' => [Application\CreatePeople::class, $people, false],
            'application update' => [Application\UpdatePeople::class, $updatePeople, false],
            'licence create' => [Licence\CreatePeople::class, $people, false],
            'licence update' => [Licence\UpdatePeople::class, $updatePeople, false],
            'organisation create' => [OrganisationPerson\Create::class, ['organisation' => 1, 'person' => $person], true],
            'organisation update' => [
                OrganisationPerson\Update::class,
                ['id' => 1, 'version' => 1, 'person' => $person],
                true,
            ],
        ];
    }
}
