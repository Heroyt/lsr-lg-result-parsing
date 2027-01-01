<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\LaserMaxx;

use Lsr\Logging\Exceptions\DirectoryCreationException;
use Lsr\Logging\Exceptions\FileSystemException;

/**
 * Which value of a `HITS` row holds the hits on which vest, for the parsers of both LaserMaxx systems.
 */
trait ReadsHitColumns
{
    /**
     * The console writes a column for every `HITS` row, in the order of the rows. A pack that failed to send its results
     * keeps its `PACK` row but has neither a row nor a column, so the columns cannot be counted from the `PACK` rows.
     *
     * @param array<string> $titles
     * @param array<string> $argsAll
     *
     * @return array<int, int>|null argument index of a `HITS` row by the vest hit; null (with a warning) when a row
     *                              does not have a column for every row
     */
    private function getHitColumns(array $titles, array $argsAll): ?array {
        $rows = [];
        foreach ($titles as $key => $title) {
            if ($title === 'HITS') {
                $rows[] = $this->getArgs($argsAll[$key]);
            }
        }

        $columns = [];
        foreach ($rows as $column => $row) {
            if (count($row) !== count($rows) + 1) {
                break;
            }
            $columns[(int)$row[0]] = $column + 1;
        }
        if (count($columns) === count($rows)) {
            return $columns;
        }

        try {
            $this->logger?->warning(
                'HITS columns do not match the HITS rows, reading them in the order of the PACK rows',
                ['file' => $this->getSourceBaseName()],
            );
        } catch (DirectoryCreationException | FileSystemException) {
        }
        return null;
    }
}
