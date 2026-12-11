<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\LaserMaxx;

use DateTimeImmutable;
use Lsr\Lg\Results\GameStatus;
use Lsr\Lg\Results\LaserMaxx\Evo5\ResultsParser as Evo5ResultsParser;
use Lsr\Lg\Results\LaserMaxx\Evo6\ResultsParser as Evo6ResultsParser;

/**
 * Reads the status of a LaserMaxx results file without parsing it.
 *
 * The parser class (Evo5 or Evo6, or any subclass of them) supplies the system identifier, the line pattern, the
 * "no date" marker and the file detection. Only the first 16 KiB of a file is read, which is enough for the `GAME`
 * and `TIMING` lines even while the game is still running and the file is incomplete.
 *
 * An application parser exposes it as:
 * `public static function readStatus(string $file, ?string $contents = null): GameStatus {
 *     return LaserMaxxStatusReader::read(static::class, $file, $contents);
 * }`
 */
final class LaserMaxxStatusReader
{
    private const int STATUS_READ_BYTES = 16384;

    /**
     * @param class-string<Evo5ResultsParser<*, *, *, *>|Evo6ResultsParser<*, *, *, *>> $parser
     * @param string $file Path to the results file
     * @param string|null $contents Already loaded (possibly partial) contents; the file is read when omitted
     */
    public static function read(string $parser, string $file, ?string $contents = null): GameStatus {
        $system = $parser::SYSTEM;
        $contents ??= self::readContents($file);
        if ($contents === null || $contents === '' || ! $parser::checkFile($file, $contents)) {
            return GameStatus::unknown($system);
        }

        preg_match_all($parser::REGEXP, $contents, $matches);
        $titles = $matches[1];
        $argsAll = $matches[2];

        if ($titles === [] || $argsAll === []) {
            return GameStatus::unknown($system);
        }

        $emptyDate = $parser::EMPTY_DATE;
        $fileNumber = null;
        $playerCount = null;
        $loadedAt = null;
        $playStartedAt = null;
        $playEndedAt = null;
        $realEndedAt = null;
        $importedAt = null;

        foreach ($titles as $key => $title) {
            $args = self::splitArgs($argsAll[$key]);
            $argsCount = count($args);

            if ($title === 'GAME' && $argsCount === 5) {
                $fileNumber = (int)$args[0];
                $loadedAt = self::parseDate($args[2], $emptyDate);
                $importedAt = self::parseDate($args[3], $emptyDate);
                $playerCount = (int)$args[4];
                continue;
            }

            if ($title === 'TIMING' && ($argsCount === 5 || $argsCount === 6)) {
                $playStartedAt = self::parseDate($args[3], $emptyDate);
                $playEndedAt = self::parseDate($args[4], $emptyDate);
                $realEndedAt = isset($args[5]) ? self::parseDate($args[5], $emptyDate) : null;
            }
        }

        return new GameStatus(
            system     : $system,
            fileNumber : $fileNumber,
            playerCount: $playerCount,
            loadedAt   : $loadedAt,
            playStartedAt: $playStartedAt,
            playEndedAt: $playEndedAt,
            realEndedAt: $realEndedAt,
            importedAt : $importedAt,
        );
    }

    private static function readContents(string $file): ?string {
        if ( ! is_file($file) || ! is_readable($file)) {
            return null;
        }

        $contents = file_get_contents($file, false, null, 0, self::STATUS_READ_BYTES);
        return is_string($contents) && $contents !== '' ? $contents : null;
    }

    /**
     * @return string[]
     */
    private static function splitArgs(string $args): array {
        return array_map('trim', explode(',', $args));
    }

    private static function parseDate(string $value, string $emptyDate): ?DateTimeImmutable {
        if ($value === '' || $value === $emptyDate) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('YmdHis', $value);
        return $date === false ? null : $date;
    }
}
