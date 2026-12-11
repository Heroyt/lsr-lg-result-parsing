<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

/**
 * Low-level helpers of the LaserForce TDF text format (see `docs/laserforce-tdf.md`).
 */
final class Tdf
{
    /** Record types (the first column of every line). */
    public const string RECORD_INFO = '0';
    public const string RECORD_MISSION = '1';
    public const string RECORD_TEAM = '2';
    public const string RECORD_ENTITY_START = '3';
    public const string RECORD_EVENT = '4';
    public const string RECORD_SCORE = '5';
    public const string RECORD_ENTITY_END = '6';
    public const string RECORD_SM5_STATS = '7';
    public const string RECORD_TEAM_CHANGE = '8';

    /** Names of the record types, as written in the header lines (`;N/name`). */
    public const array RECORD_NAMES = [
        self::RECORD_INFO        => 'info',
        self::RECORD_MISSION     => 'mission',
        self::RECORD_TEAM        => 'team',
        self::RECORD_ENTITY_START => 'entity-start',
        self::RECORD_EVENT       => 'event',
        self::RECORD_SCORE       => 'score',
        self::RECORD_ENTITY_END  => 'entity-end',
        self::RECORD_SM5_STATS   => 'sm5-stats',
        self::RECORD_TEAM_CHANGE => 'team-change',
    ];

    /** Columns of every record type after the record type column, as declared in the header lines. */
    public const array COLUMNS = [
        self::RECORD_INFO         => ['file-version', 'program-version', 'centre'],
        self::RECORD_MISSION      => ['type', 'desc', 'start', 'duration', 'penalty'],
        self::RECORD_TEAM         => ['index', 'desc', 'colour-enum', 'colour-desc', 'colour-rgb'],
        self::RECORD_ENTITY_START => ['time', 'id', 'type', 'desc', 'team', 'level', 'category', 'battlesuit'],
        self::RECORD_EVENT        => ['time', 'type', 'varies'],
        self::RECORD_SCORE        => ['time', 'entity', 'old', 'delta', 'new'],
        self::RECORD_ENTITY_END   => ['time', 'id', 'type', 'score'],
        self::RECORD_SM5_STATS    => [
            'id',
            'shotsHit',
            'shotsFired',
            'timesZapped',
            'timesMissiled',
            'missileHits',
            'nukesDetonated',
            'nukesActivated',
            'nukeCancels',
            'medicHits',
            'ownMedicHits',
            'medicNukes',
            'scoutRapid',
            'lifeBoost',
            'ammoBoost',
            'livesLeft',
            'shotsLeft',
            'penalties',
            'shot3Hit',
            'ownNukeCancels',
            'shotOpponent',
            'shotTeam',
            'missiledOpponent',
            'missiledTeam',
        ],
        self::RECORD_TEAM_CHANGE  => ['time', 'entity', 'old-team', 'new-team'],
    ];

    /** The first line of every TDF file declares the columns of the info record. */
    public const string FORMAT_MARKER = ';0/info';

    public const string ENTITY_TYPE_PLAYER = 'player';
    public const string ENTITY_TYPE_STANDARD_TARGET = 'standard-target';

    private const string BOM_UTF16LE = "\xFF\xFE";
    private const string BOM_UTF16BE = "\xFE\xFF";
    private const string BOM_UTF8 = "\xEF\xBB\xBF";

    private function __construct() {
    }

    /**
     * The header line that declares the columns of a record type, e.g. `;5/score<TAB>time<TAB>entity...`.
     */
    public static function headerLine(string $recordType): string {
        return ';' . $recordType . '/' . self::RECORD_NAMES[$recordType] . "\t" . implode(
            "\t",
            self::COLUMNS[$recordType],
        );
    }

    /**
     * Convert the raw bytes of a TDF file (UTF-16LE with BOM as written by the vendor software) to UTF-8.
     *
     * UTF-16BE and UTF-8 (with or without BOM) are accepted too; text without a BOM is taken as UTF-8.
     */
    public static function decode(string $raw): string {
        if (str_starts_with($raw, self::BOM_UTF16LE)) {
            return mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
        }
        if (str_starts_with($raw, self::BOM_UTF16BE)) {
            return mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
        }
        if (str_starts_with($raw, self::BOM_UTF8)) {
            return substr($raw, 3);
        }
        return $raw;
    }

    /**
     * Convert UTF-8 text to the vendor's file encoding: UTF-16LE with BOM.
     */
    public static function encode(string $text): string {
        return self::BOM_UTF16LE . mb_convert_encoding($text, 'UTF-16LE', 'UTF-8');
    }

    /**
     * Check if the (raw, not decoded) contents start like a TDF file.
     */
    public static function looksLikeTdf(string $raw): bool {
        // Decoding only the beginning is enough; an even number of bytes keeps UTF-16 code units whole.
        return str_starts_with(self::decode(substr($raw, 0, 128)), self::FORMAT_MARKER . "\t");
    }
}
