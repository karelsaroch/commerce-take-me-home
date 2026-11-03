<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Infrastructure\Http\ApiException;
use Symfony\Component\Uid\Uuid;

final readonly class IdListParser
{
    public const int MAX_IDS = 50;

    /**
     * @return list<string>
     */
    public function parse(string $parameter, string $value): array
    {
        $ids = array_values(array_unique(array_filter(array_map(trim(...), explode(',', $value)), static fn (string $id): bool => $id !== '')));

        if ($ids === []) {
            throw ApiException::unprocessable('validation_failed', sprintf('Query parameter "%s" is required.', $parameter));
        }

        if (count($ids) > self::MAX_IDS) {
            throw ApiException::unprocessable('validation_failed', sprintf('Query parameter "%s" accepts at most %d ids.', $parameter, self::MAX_IDS));
        }

        foreach ($ids as $id) {
            if (!Uuid::isValid($id)) {
                throw ApiException::unprocessable('validation_failed', sprintf('"%s" in "%s" is not a uuid.', $id, $parameter));
            }
        }

        return array_map(strtolower(...), $ids);
    }
}
