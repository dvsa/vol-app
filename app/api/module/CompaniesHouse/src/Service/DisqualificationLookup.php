<?php

declare(strict_types=1);

namespace Dvsa\Olcs\CompaniesHouse\Service;

use Dvsa\Olcs\CompaniesHouse\Service\Exception\RateLimitException;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\ServiceException;

class DisqualificationLookup
{
    public const MAX_MATCHES = 5;

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @return array{matches: array, more: bool} "more" when the register has further matches than are returned
     */
    public function find(string $forename, string $familyName, ?\DateTimeInterface $birthDate): array
    {
        $results = $this->client->searchDisqualifiedOfficers(trim($forename . ' ' . $familyName));
        $matches = [];

        foreach ($results['items'] ?? [] as $item) {
            $officerId = $this->officerId($item);

            if (
                $officerId === null
                || !$this->nameMatches((string) ($item['title'] ?? ''), $forename, $familyName)
                || !$this->birthMonthMatches($item['date_of_birth'] ?? null, $birthDate)
            ) {
                continue;
            }

            if (count($matches) === self::MAX_MATCHES) {
                return ['matches' => $matches, 'more' => true];
            }

            $matches[] = $this->match($item, $officerId, $birthDate);
        }

        return ['matches' => $matches, 'more' => false];
    }

    private function officerId(array $item): ?string
    {
        $link = $item['links']['self'] ?? '';

        return preg_match('#^/disqualified-officers/natural/([A-Za-z0-9_-]+)$#', $link, $matches) === 1
            ? $matches[1]
            : null;
    }

    private function nameMatches(string $title, string $forename, string $familyName): bool
    {
        $title = ' ' . $this->normalise($title) . ' ';
        $firstName = explode(' ', $this->normalise($forename))[0];
        $familyName = $this->normalise($familyName);

        return $firstName !== ''
            && $familyName !== ''
            && str_starts_with($title, ' ' . $firstName . ' ')
            && str_ends_with($title, ' ' . $familyName . ' ');
    }

    /**
     * Some register entries have no date of birth, so those can only be matched on name
     */
    private function birthMonthMatches(?string $registerBirthDate, ?\DateTimeInterface $birthDate): bool
    {
        if ($birthDate === null || empty($registerBirthDate)) {
            return true;
        }

        return substr($registerBirthDate, 0, 7) === $birthDate->format('Y-m');
    }

    /**
     * Companies House answers some disqualification records with a 500 every time. Those are still returned
     * as matches, without details, so that a disqualified person is never reported as not found
     */
    private function match(array $item, string $officerId, ?\DateTimeInterface $birthDate): array
    {
        try {
            $record = $this->client->getNaturalDisqualification($officerId);
        } catch (RateLimitException $exception) {
            throw $exception;
        } catch (ServiceException) {
            $record = null;
        }

        $registerBirthDate = $record['date_of_birth'] ?? ($item['date_of_birth'] ?? null);
        $registerBirthDate = empty($registerBirthDate) ? null : substr((string) $registerBirthDate, 0, 10);

        return [
            'name' => $record === null ? $this->collapse((string) ($item['title'] ?? '')) : $this->name($record),
            'birthDate' => $registerBirthDate,
            'birthDateMatches' => $birthDate !== null && $registerBirthDate === $birthDate->format('Y-m-d'),
            'detailsAvailable' => $record !== null,
            'disqualifications' => array_map($this->disqualification(...), $record['disqualifications'] ?? []),
        ];
    }

    private function name(array $record): string
    {
        return implode(
            ' ',
            array_filter(
                [
                    $record['title'] ?? null,
                    $record['forename'] ?? null,
                    $record['other_forenames'] ?? null,
                    $record['surname'] ?? null,
                ]
            )
        );
    }

    private function disqualification(array $disqualification): array
    {
        $from = $disqualification['disqualified_from'] ?? null;
        $until = $disqualification['disqualified_until'] ?? null;

        return [
            'startDate' => $from,
            'endDate' => $until,
            'periodMonths' => $this->months($from, $until),
            'type' => $disqualification['disqualification_type'] ?? null,
            'caseIdentifier' => $disqualification['case_identifier'] ?? null,
            'companyNames' => $disqualification['company_names'] ?? [],
            'courtName' => $disqualification['court_name'] ?? null,
            'act' => $disqualification['reason']['act'] ?? null,
            'section' => $disqualification['reason']['section'] ?? null,
            'reason' => $disqualification['reason']['description_identifier'] ?? null,
        ];
    }

    private function months(?string $from, ?string $until): ?int
    {
        $start = $from === null ? false : \DateTimeImmutable::createFromFormat('!Y-m-d', $from);
        $end = $until === null ? false : \DateTimeImmutable::createFromFormat('!Y-m-d', $until);

        if ($start === false || $end === false || $end < $start) {
            return null;
        }

        $diff = $start->diff($end->modify('+1 day'));

        return $diff->y * 12 + $diff->m;
    }

    private function normalise(string $value): string
    {
        return mb_strtolower($this->collapse($value));
    }

    private function collapse(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }
}
