<?php

declare(strict_types=1);

namespace Olcs\Data\Mapper;

use Common\Data\Mapper\MapperInterface;

class CompaniesHouseDisqualification implements MapperInterface
{
    /**
     * @param array $data Result of the CompaniesHouseDisqualifications query
     *
     * @return array Disqualify form values: notes always, and the dates when Companies House returned any
     */
    #[\Override]
    public static function mapFromResult(array $data)
    {
        $matches = $data['result'] ?? [];
        $lines = [];

        foreach ($matches as $match) {
            $lines[] = sprintf(
                '%s, born %s (%s).',
                $match['name'],
                self::date($match['birthDate'] ?? null) ?? 'date not given',
                ($match['birthDateMatches'] ?? false)
                    ? 'full date of birth matches'
                    : 'full date of birth not confirmed'
            );

            if (!($match['detailsAvailable'] ?? true)) {
                $lines[] = 'Companies House did not return the details of this disqualification.';
            }

            foreach ($match['disqualifications'] ?? [] as $disqualification) {
                $lines[] = self::disqualification($disqualification);
            }
        }

        if ($data['more'] ?? false) {
            $lines[] = 'Companies House has more possible matches than are listed here.';
        }

        $formData = ['notes' => implode("\r\n", $lines)];
        $disqualification = self::disqualificationToUse($matches);

        if ($disqualification !== null) {
            $formData['isDisqualified'] = 'Y';
            $formData['startDate'] = $disqualification['startDate'];
            $formData['period'] = $disqualification['periodMonths'] === null
                ? ''
                : (string) $disqualification['periodMonths'];
        }

        return $formData;
    }

    private static function disqualificationToUse(array $matches): ?array
    {
        $confirmed = array_filter($matches, static fn($match) => $match['birthDateMatches'] ?? false);
        $latest = null;

        foreach ($confirmed === [] ? $matches : $confirmed as $match) {
            foreach ($match['disqualifications'] ?? [] as $disqualification) {
                if (empty($disqualification['startDate'])) {
                    continue;
                }

                if ($latest === null || self::endDate($disqualification) > self::endDate($latest)) {
                    $latest = $disqualification;
                }
            }
        }

        return $latest;
    }

    private static function endDate(array $disqualification): string
    {
        return $disqualification['endDate'] ?? '9999-12-31';
    }

    private static function disqualification(array $disqualification): string
    {
        $parts = [
            sprintf(
                'Disqualified %s to %s',
                self::date($disqualification['startDate'] ?? null) ?? 'date not given',
                self::date($disqualification['endDate'] ?? null) ?? 'date not given'
            ),
        ];

        if (!empty($disqualification['type'])) {
            $parts[0] .= ' (' . self::words($disqualification['type']) . ')';
        }

        if (!empty($disqualification['caseIdentifier'])) {
            $parts[] = 'Case ' . $disqualification['caseIdentifier'];
        }

        if (!empty($disqualification['courtName'])) {
            $parts[] = $disqualification['courtName'];
        }

        if (!empty($disqualification['companyNames'])) {
            $parts[] = 'Companies: ' . implode(', ', $disqualification['companyNames']);
        }

        if (!empty($disqualification['act'])) {
            $parts[] = ucfirst(self::words($disqualification['act']))
                . (empty($disqualification['section']) ? '' : ', section ' . $disqualification['section']);
        }

        return implode('. ', $parts) . '.';
    }

    private static function date(?string $date): ?string
    {
        $parsed = $date === null ? false : \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed === false ? null : $parsed->format('d/m/Y');
    }

    private static function words(string $identifier): string
    {
        return str_replace('-', ' ', $identifier);
    }
}
