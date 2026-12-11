<?php

declare(strict_types=1);

namespace Dvsa\Olcs\CompaniesHouse\Service;

use Dvsa\Olcs\CompaniesHouse\Service\Exception\ServiceException;
use Laminas\Http\Exception\ExceptionInterface as HttpException;

class PeopleLookup
{
    public const PERSON_ROLES = [
        'director',
        'nominee-director',
        'llp-member',
        'llp-designated-member',
    ];

    public const CORPORATE_ROLES = [
        'corporate-director',
        'corporate-nominee-director',
        'corporate-llp-member',
        'corporate-llp-designated-member',
    ];

    public const TITLES = [
        'dr' => 'title_dr',
        'miss' => 'title_miss',
        'mr' => 'title_mr',
        'mrs' => 'title_mrs',
        'ms' => 'title_ms',
    ];

    public const NAME_MAX_LENGTH = 35;

    public function __construct(private readonly Client $client)
    {
    }

    public function getPeople(string $companyNumber): array
    {
        $people = [];

        foreach ($this->client->getActiveOfficers($companyNumber) as $officer) {
            $role = $officer['officer_role'] ?? '';

            if (in_array($role, self::CORPORATE_ROLES, true)) {
                $people[] = [
                    'name' => $officer['name'] ?? '',
                    'role' => $role,
                    'isCorporate' => true,
                ];
            } elseif (in_array($role, self::PERSON_ROLES, true)) {
                $people[] = $this->person($officer, $role, $this->namesFromListName($officer['name'] ?? ''));
            }
        }

        return $people;
    }

    public function getPerson(string $companyNumber, string $officerId): ?array
    {
        foreach ($this->client->getActiveOfficers($companyNumber) as $officer) {
            $role = $officer['officer_role'] ?? '';

            if ($this->officerId($officer) !== $officerId || !in_array($role, self::PERSON_ROLES, true)) {
                continue;
            }

            $names = $this->nameElements($officerId, $companyNumber)
                ?? $this->namesFromListName($officer['name'] ?? '');

            return $this->person($officer, $role, $names);
        }

        return null;
    }

    private function person(array $officer, string $role, array $names): array
    {
        return [
            'officerId' => $this->officerId($officer),
            'name' => $officer['name'] ?? '',
            'role' => $role,
            'isCorporate' => false,
            'title' => self::TITLES[strtolower(trim((string) ($names['title'] ?? ''), " .\t"))] ?? null,
            'forename' => $this->name(($names['forename'] ?? '') . ' ' . ($names['other_forenames'] ?? '')),
            'familyName' => $this->name($names['surname'] ?? ''),
            'otherName' => $this->name($this->formerNames($officer['former_names'] ?? [])),
            'birthMonth' => isset($officer['date_of_birth']['month']) ? (int) $officer['date_of_birth']['month'] : null,
            'birthYear' => isset($officer['date_of_birth']['year']) ? (int) $officer['date_of_birth']['year'] : null,
        ];
    }

    /**
     * Cut to the length a person record holds, so the pre-filled form and the saved person agree
     */
    private function name(string $name): string
    {
        return trim(mb_substr(trim($name), 0, self::NAME_MAX_LENGTH));
    }

    private function officerId(array $officer): ?string
    {
        $link = $officer['links']['officer']['appointments'] ?? '';

        return preg_match('#^/officers/([A-Za-z0-9_-]+)/appointments$#', $link, $matches) === 1 ? $matches[1] : null;
    }

    private function nameElements(string $officerId, string $companyNumber): ?array
    {
        try {
            $appointments = $this->client->getOfficerAppointments($officerId);
        } catch (ServiceException | HttpException) {
            return null;
        }

        $elsewhere = null;

        foreach ($appointments['items'] ?? [] as $appointment) {
            if (empty($appointment['name_elements']['surname'])) {
                continue;
            }

            $appointedTo = strtoupper((string) ($appointment['appointed_to']['company_number'] ?? ''));

            if ($appointedTo === strtoupper($companyNumber)) {
                return $appointment['name_elements'];
            }

            $elsewhere ??= $appointment['name_elements'];
        }

        return $elsewhere;
    }

    private function namesFromListName(string $name): array
    {
        $parts = array_map(trim(...), explode(',', $name));

        return [
            'surname' => $parts[0],
            'forename' => $parts[1] ?? '',
            'title' => $parts[2] ?? '',
        ];
    }

    private function formerNames(array $formerNames): string
    {
        return implode(
            ', ',
            array_filter(
                array_map(
                    fn($formerName) => trim(($formerName['forenames'] ?? '') . ' ' . ($formerName['surname'] ?? '')),
                    $formerNames
                )
            )
        );
    }
}
