<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Laserforce;

/**
 * Writes small TDF files for tests. Records are written in the order they were added; the header lines are written
 * with literal text on purpose (not with the library's constants) so a wrong column layout of the library fails.
 */
final class TdfBuilder
{
    private const array HEADERS = [
        '0' => ";0/info\tfile-version\tprogram-version\tcentre",
        '1' => ";1/mission\ttype\tdesc\tstart\tduration\tpenalty",
        '2' => ";2/team\tindex\tdesc\tcolour-enum\tcolour-desc\tcolour-rgb",
        '3' => ";3/entity-start\ttime\tid\ttype\tdesc\tteam\tlevel\tcategory\tbattlesuit",
        '4' => ";4/event\ttime\ttype\tvaries",
        '5' => ";5/score\ttime\tentity\told\tdelta\tnew",
        '6' => ";6/entity-end\ttime\tid\ttype\tscore",
        '8' => ";8/team-change\ttime\tentity\told-team\tnew-team",
    ];

    /** @var list<string> */
    private array $lines = [];
    /** @var array<string, true> */
    private array $headerWritten = [];
    /** @var array<string, int> */
    private array $scores = [];
    private int $neutral = 0;

    private function __construct() {
    }

    /**
     * A file with the info and mission records; add the teams next.
     */
    public static function mission(
        string $name = 'Test mission',
        int    $type = 7,
        int    $durationMs = 720000,
        string $start = '20220611120000',
    ): self {
        $builder = new self();
        $builder->add('0', '2.004', '8.307', '1-1');
        $builder->add('1', (string)$type, $name, $start, (string)$durationMs, '-1000');
        return $builder;
    }

    /**
     * @param  int  $colour  Vendor colour number (1 red, 2 green, 4 blue, ...).
     */
    public function team(int $index, string $name, int $colour = 1, string $colourName = 'Red'): self {
        return $this->add('2', (string)$index, $name, (string)$colour, $colourName, '#FF0000');
    }

    public function neutralTeam(int $index): self {
        $this->neutral = $index;
        return $this->add('2', (string)$index, 'Neutrální', '0', 'None', '#808080');
    }

    public function player(
        string $id,
        string $name,
        int    $team,
        int    $time = 1,
        int    $level = 0,
        int    $category = 0,
        string $battlesuit = 'Suit',
    ): self {
        return $this->add(
            '3',
            $this->time($time),
            $id,
            'player',
            $name,
            (string)$team,
            (string)$level,
            (string)$category,
            $battlesuit,
        );
    }

    public function target(string $id, string $name = 'Target', ?int $team = null): self {
        return $this->add('3', $this->time(1), $id, 'standard-target', $name, (string)($team ?? $this->neutral), '0', '0', $name);
    }

    /**
     * @param  string  ...$arguments  Columns after the event code.
     */
    public function event(int $time, string $code, string ...$arguments): self {
        return $this->add('4', $this->time($time), $code, ...$arguments);
    }

    /** `A hits B` (code 0206). */
    public function hit(int $time, string $shooter, string $victim, string $code = '0206'): self {
        return $this->event($time, $code, $shooter, ' trefil ', $victim);
    }

    public function miss(int $time, string $shooter): self {
        return $this->event($time, '0201', $shooter, ' misses');
    }

    /** A score record; the old and new values are counted from the previous score records of the entity. */
    public function score(int $time, string $entity, int $delta): self {
        $old = $this->scores[$entity] ?? 0;
        $this->scores[$entity] = $old + $delta;
        return $this->add('5', $this->time($time), $entity, (string)$old, (string)$delta, (string)($old + $delta));
    }

    public function teamChange(int $time, string $player, int $oldTeam, int $newTeam): self {
        return $this->add('8', $this->time($time), $player, (string)$oldTeam, (string)$newTeam);
    }

    public function end(string $id, int $time, int $score, int $type = 2): self {
        return $this->add('6', $this->time($time), $id, sprintf('%02d', $type), (string)$score);
    }

    /** The mission start and end events. */
    public function startEvent(): self {
        return $this->event(0, '0100', '* Začátek Mise *');
    }

    public function endEvent(int $time): self {
        return $this->event($time, '0101', '* Konec Mise *');
    }

    /** A line as it is (for malformed files). */
    public function raw(string $line): self {
        $this->lines[] = $line;
        return $this;
    }

    public function text(string $eol = "\r\n"): string {
        return implode($eol, $this->lines) . $eol;
    }

    /** The file as the vendor software writes it: UTF-16LE with BOM. */
    public function bytes(): string {
        return "\xFF\xFE" . mb_convert_encoding($this->text(), 'UTF-16LE', 'UTF-8');
    }

    private function add(string $type, string ...$columns): self {
        if ( ! isset($this->headerWritten[$type]) && isset(self::HEADERS[$type])) {
            $this->headerWritten[$type] = true;
            $this->lines[] = self::HEADERS[$type];
        }
        $this->lines[] = $type . "\t" . implode("\t", $columns);
        return $this;
    }

    private function time(int $milliseconds): string {
        return sprintf('%07d', $milliseconds);
    }
}
