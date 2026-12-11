<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Laserforce;

require_once __DIR__ . '/../Mocks/Laserforce/bootstrap.php';

use Lsr\Exceptions\FileException;
use Lsr\Lg\Results\Enums\GameModeType;
use Lsr\Lg\Results\Exception\ResultsParseException;
use Lsr\Lg\Results\Laserforce\EventType;
use Lsr\Lg\Results\Laserforce\MissionType;
use Lsr\Lg\Results\Laserforce\PlayerRole;
use Lsr\Lg\Results\Laserforce\TargetHitType;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\GameModeProvider;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\Parser;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Edge cases of the parser on small hand-written files.
 */
final class ResultsParserTest extends LaserforceTestCase
{
    /**
     * Two teams (Red 0: Ann, Ben; Blue 1: Cyril), a neutral team 2 with a target.
     */
    private static function teamGame(int $type = 7): TdfBuilder {
        return TdfBuilder::mission('Team mission', $type)
            ->team(0, 'Red team', 1, 'Red')
            ->team(1, 'Blue team', 4, 'Blue')
            ->neutralTeam(2)
            ->startEvent()
            ->player('#ann', 'Ann', 0)
            ->player('#ben', 'Ben', 0)
            ->player('#cyr', 'Cyril', 1)
            ->target('@1', 'Base');
    }

    public function test_friendly_fire_is_counted_per_side(): void {
        $game = self::parseText(
            self::teamGame()
                ->hit(1000, '#ann', '#cyr')
                ->hit(2000, '#ann', '#ben')
                ->hit(3000, '#cyr', '#ann')
                ->hit(4000, '#ben', '#ann')
                ->text(),
        );
        $players = self::playersById($game);

        // Ann: hit Cyril (opponent) and Ben (teammate)
        self::assertSame(2, $players['#ann']->hits);
        self::assertSame(1, $players['#ann']->hitsOther);
        self::assertSame(1, $players['#ann']->hitsOwn);
        // Ann was hit by Cyril and by Ben
        self::assertSame(2, $players['#ann']->deaths);
        self::assertSame(1, $players['#ann']->deathsOther);
        self::assertSame(1, $players['#ann']->deathsOwn);
        self::assertSame(1, $players['#ben']->deathsOwn);
        self::assertSame(1, $players['#ben']->hitsOwn);
        self::assertSame(0, $players['#ben']->hitsOther);
        self::assertSame(1, $players['#cyr']->deathsOther);
        self::assertSame(1, $players['#cyr']->hitsOther);
        // Every hit of the matrix
        self::assertSame(1, $players['#ann']->getHitsPlayer($players['#ben']));
        self::assertSame(0, $players['#ben']->getHitsPlayer($players['#cyr']));
    }

    public function test_players_of_solo_missions_are_no_teammates(): void {
        $game = self::parseText(
            TdfBuilder::mission('Solo mission')
                ->team(0, 'Players', 11, 'Fire')
                ->neutralTeam(1)
                ->player('#a', 'A', 0)
                ->player('#b', 'B', 0)
                ->hit(1000, '#a', '#b')
                ->hit(2000, '#b', '#a', '0208')
                ->text(),
        );
        $players = self::playersById($game);

        self::assertSame(GameModeType::SOLO, $game->gameType);
        self::assertSame(1, $game->teamCount);
        // Same team index, but a normal hit; the dedicated friendly fire code is still an own hit
        self::assertSame([1, 0], [$players['#a']->hitsOther, $players['#a']->hitsOwn]);
        self::assertSame([0, 1], [$players['#b']->hitsOther, $players['#b']->hitsOwn]);
        self::assertSame([1, 0], [$players['#b']->deathsOther, $players['#b']->deathsOwn]);
    }

    public function test_team_change_decides_who_the_teammates_are(): void {
        $game = self::parseText(
            self::teamGame()
                ->hit(1000, '#ann', '#cyr')
                ->teamChange(2000, '#cyr', 1, 0)
                ->hit(3000, '#ann', '#cyr')
                ->teamChange(4000, '#ann', 0, 1)
                ->hit(5000, '#ann', '#cyr')
                ->hit(6000, '#ann', '#ben')
                ->text(),
        );
        $ann = self::playersById($game)['#ann'];

        // 1000: opponent; 3000: teammate (Cyril joined Red); after Ann moved to Blue the others (Cyril, Ben) are
        // opponents
        self::assertSame(3, $ann->hitsOther);
        self::assertSame(1, $ann->hitsOwn);
        // The player keeps the team of the entity record
        self::assertSame(0, $ann->teamNum);
        self::assertSame(0, $ann->team?->index);
        // The change is in the log
        $changes = array_values(array_filter($game->events, static fn ($e) => $e->type === EventType::TEAM_CHANGE));
        self::assertCount(2, $changes);
        self::assertSame(['1', '0'], $changes[0]->arguments);
        self::assertSame(0, $changes[0]->team?->index);
        self::assertSame(2000, $changes[0]->time);
    }

    public function test_rockets_are_no_shots(): void {
        $game = self::parseText(
            self::teamGame()
                ->event(1000, '0300', '#ann', ' zaměřuje ', '#cyr')
                ->event(1500, '0306', '#ann', ' raketnul ', '#cyr')
                ->event(2000, '0306', '#ann', ' raketnul ', '#ben')
                ->event(2500, '0301', '#ann', ' minul ', '@1')
                ->event(3000, '0303', '#ann', ' zničil ', '@1')
                ->text(),
        );
        $players = self::playersById($game);
        $ann = $players['#ann'];

        self::assertSame(0, $ann->shots);
        self::assertSame(2, $ann->rocketCount);
        self::assertSame(1, $ann->rocketTargetCount);
        self::assertSame(1, $ann->rocketMissCount);
        self::assertSame([2, 1, 1], [$ann->hits, $ann->hitsOther, $ann->hitsOwn]);
        self::assertSame(1, $players['#cyr']->rocketDeathCount);
        self::assertSame(1, $ann->targetsDestroyedCount);
        self::assertSame(1, $ann->targetHits[TargetHitType::DESTROYED->value]['@1']->count);
    }

    public function test_target_hits(): void {
        $game = self::parseText(
            self::teamGame()
                ->event(1000, '0203', '#ann', ' trefil ', '@1')
                ->event(2000, '0203', '#ann', ' trefil ', '@1')
                ->event(3000, '0204', '#ann', ' zničil ', '@1')
                ->event(4000, '0202', '#ann', ' minul ', '@1')
                ->miss(5000, '#ann')
                ->text(),
        );
        $ann = self::playersById($game)['#ann'];

        self::assertSame(5, $ann->shots);
        self::assertSame(0, $ann->hits);
        self::assertSame(2, $ann->targetHitsCount);
        self::assertSame(1, $ann->targetsDestroyedCount);
        self::assertSame(2, $ann->targetHits['hits']['@1']->count);
        self::assertSame(1, $ann->targetHits['destroyed']['@1']->count);
        self::assertSame('@1', $ann->targetHits['hits']['@1']->target->identifier);
        self::assertSame(0, $ann->accuracy);
    }

    public function test_accuracy(): void {
        $builder = self::teamGame()->hit(1000, '#ann', '#cyr');
        for ($i = 0; $i < 2; $i++) {
            $builder->miss(2000 + $i, '#ann');
        }
        $ann = self::playersById(self::parseText($builder->text()))['#ann'];

        self::assertSame([3, 1, 2, 33], [$ann->shots, $ann->hits, $ann->miss, $ann->accuracy]);
    }

    public function test_unknown_event_codes_are_kept_and_ignored(): void {
        $game = self::parseText(
            self::teamGame()
                ->event(1000, '0FFF', '#ann', ' does something new ', '#cyr')
                ->text(),
        );

        $event = $game->events[1];
        self::assertSame('0FFF', $event->typeId);
        self::assertNull($event->type);
        self::assertSame('Ann', $event->actor1?->name);
        self::assertSame('Cyril', $event->actor2?->name);
        $ann = self::playersById($game)['#ann'];
        self::assertSame([0, 0, 0], [$ann->shots, $ann->hits, $ann->deaths]);
    }

    public function test_teams_are_found_in_events_by_name(): void {
        $game = self::parseText(
            self::teamGame(27)
                ->event(1000, '1101', 'Blue tým', ' je eliminován')
                ->event(2000, '1102', 'Red team', ' vyhrál!!')
                ->event(3000, '1101', 'Unknown tým', ' je eliminován')
                ->text(),
        );

        self::assertSame(1, $game->events[1]->team?->index);
        self::assertNull($game->events[1]->actor1);
        self::assertSame(0, $game->events[2]->team?->index);
        self::assertNull($game->events[3]->team);
    }

    public function test_neutral_team_is_no_team_of_the_game(): void {
        $game = self::parseText(self::teamGame()->text());

        self::assertSame(2, $game->teamCount);
        self::assertSame([0, 1], array_keys($game->teams->getAll()));
        self::assertSame(['Red team', 'Blue team'], array_map(static fn ($t) => $t->name, $game->teams->getAll()));
        // Targets of the neutral team belong to no team
        $target = $game->targets->get(1);
        self::assertNotNull($target);
        self::assertNull($target->team);
        self::assertSame(2, $target->teamNum);
        self::assertSame('Base', $target->name);
        self::assertSame($game, $target->game);
    }

    public function test_teams_without_players_are_skipped_but_teams_players_move_to_are_not(): void {
        $game = self::parseText(
            TdfBuilder::mission()
                ->team(0, 'Red team', 1, 'Red')
                ->team(1, 'Blue team', 4, 'Blue')
                ->team(2, 'Green team', 2, 'Green')
                ->neutralTeam(3)
                ->player('#ann', 'Ann', 0)
                ->teamChange(5000, '#ann', 0, 2)
                ->text(),
        );

        self::assertSame([0, 2], array_keys($game->teams->getAll()));
        self::assertSame(2, $game->normalTeamCount);
        self::assertSame(1, $game->teams->get(0)?->playerCount);
        self::assertSame(0, $game->teams->get(2)?->playerCount);
        self::assertSame(2, $game->teams->get(2)?->color);
    }

    public function test_scores_of_players_and_teams(): void {
        $game = self::parseText(
            self::teamGame()
                ->score(1000, '#ann', 100)
                ->hit(1000, '#ann', '#cyr')
                ->end('#ann', 5000, 700)
                ->end('#ben', 5000, 300)
                ->end('#cyr', 5000, -20)
                ->end('@1', 5000, 0)
                ->text(),
        );

        self::assertSame(700, self::playersById($game)['#ann']->score);
        self::assertSame(1000, $game->teams->get(0)?->score);
        self::assertSame(-20, $game->teams->get(1)?->score);
        self::assertSame(100, $game->events[1]->score1);
    }

    public function test_score_records_are_attached_by_time_and_entity(): void {
        $game = self::parseText(
            self::teamGame()
                ->score(1000, '#ann', 2)
                ->score(2999, '#ann', 100)
                ->score(3000, '#cyr', -20)
                ->score(3000, '#ben', 5)
                ->hit(3000, '#ann', '#cyr')
                ->text(),
        );

        $event = $game->events[1];
        // The record of Ann 2 s before the event is a periodic score, the one of Ben has nothing to do with the hit
        self::assertSame(100, $event->score1);
        self::assertSame(-20, $event->score2);
    }

    public function test_roles_only_in_space_marines(): void {
        $space = self::parseText(
            TdfBuilder::mission('Space Marines 5', MissionType::SPACE_MARINES->value)
                ->team(0, 'Red', 1, 'Red')->neutralTeam(1)
                ->player('#a', 'A', 0, category: 4)
                ->player('#b', 'B', 0, category: 9)
                ->text(),
        );
        $other = self::parseText(
            TdfBuilder::mission('Zombies', MissionType::ZOMBIE->value)
                ->team(0, 'Red', 1, 'Red')->neutralTeam(1)
                ->player('#a', 'A', 0, category: 4)
                ->text(),
        );

        self::assertSame(PlayerRole::MEDIC, self::playersById($space)['#a']->role);
        self::assertSame(PlayerRole::PLAYER, self::playersById($space)['#b']->role);
        self::assertSame(4, self::playersById($other)['#a']->category);
        self::assertSame(PlayerRole::PLAYER, self::playersById($other)['#a']->role);
    }

    public function test_players_and_details(): void {
        $game = self::parseText(
            self::teamGame()
                ->player('#late', 'Late joiner', 1, 120000, 3, 0, 'Suit 9')
                ->event(130000, '0E00', '#late', ' je povýšen na ', 'Gunner')
                ->end('#late', 720000, 12, 4)
                ->text(),
        );
        $late = self::playersById($game)['#late'];

        self::assertSame(4, $game->playerCount);
        self::assertSame('Late joiner', $late->name);
        self::assertSame('Suit 9', $late->battlesuit);
        self::assertSame('Suit 9', $late->vest);
        self::assertSame(120000, $late->startTime);
        self::assertSame(720000, $late->endTime);
        self::assertSame(4, $late->endType);
        self::assertSame(4, $late->level);
        self::assertSame(1, $late->team?->index);
        self::assertSame($game, $late->game);
        self::assertSame($late, $game->players->get(4));
    }

    public function test_events_of_the_same_time_keep_their_order(): void {
        $game = self::parseText(
            self::teamGame()
                ->hit(1000, '#ann', '#cyr')
                ->miss(1000, '#ben')
                ->hit(1000, '#cyr', '#ann')
                ->text(),
        );

        self::assertSame(
            ['0100', '0206', '0201', '0206'],
            array_map(static fn ($e) => $e->typeId, $game->events),
        );
        self::assertSame('#ann', $game->events[1]->actor1?->identifier);
        self::assertSame('#ben', $game->events[2]->actor1?->identifier);
        self::assertSame('#cyr', $game->events[3]->actor1?->identifier);
        // The verb text is kept as it is in the file, with its spaces
        self::assertSame(['#ann', ' trefil ', '#cyr'], $game->events[1]->arguments);
    }

    public function test_mission_times(): void {
        $game = self::parseText(
            self::teamGame()
                ->event(31500, '0101', '* Konec Mise *')
                ->text(),
        );

        self::assertSame('2022-06-11 12:00:00', $game->start?->format('Y-m-d H:i:s'));
        self::assertSame('2022-06-11 12:00:31', $game->end?->format('Y-m-d H:i:s'));
        self::assertSame(12, $game->timing?->gameLength);
        self::assertSame(0, $game->timing?->before);
        self::assertSame(0, $game->timing?->after);
    }

    public function test_mission_without_end_event_ends_with_the_last_record(): void {
        $game = self::parseText(self::teamGame()->hit(61000, '#ann', '#cyr')->text());

        self::assertSame('2022-06-11 12:01:01', $game->end?->format('Y-m-d H:i:s'));
        self::assertSame(61000, $game->getMeta()['endTime']);
    }

    public function test_file_metadata(): void {
        $game = self::parseText(self::teamGame()->text());

        $meta = $game->getMeta();
        self::assertSame('2.004', $meta['fileVersion']);
        self::assertSame('8.307', $meta['programVersion']);
        self::assertSame('1-1', $meta['centre']);
        self::assertSame(-1000, $meta['scorePenalty']);
        self::assertSame(720000, $meta['duration']);
        self::assertSame(
            [
                0 => ['name' => 'Red team', 'colour' => 1, 'colourName' => 'Red', 'rgb' => '#FF0000'],
                1 => ['name' => 'Blue team', 'colour' => 4, 'colourName' => 'Blue', 'rgb' => '#FF0000'],
                2 => ['name' => 'Neutrální', 'colour' => 0, 'colourName' => 'None', 'rgb' => '#808080'],
            ],
            $meta['teams'],
        );
    }

    public function test_results_file_and_time_of_the_source(): void {
        $game = Parser::create()
            ->setSource('/arena/20-7 20220611120000 - Team mission.tdf', self::teamGame()->bytes(), 1654948800)
            ->parse();

        self::assertSame('20-7 20220611120000 - Team mission', $game->resultsFile);
        self::assertSame(1654948800, $game->fileTime?->getTimestamp());
    }

    public function test_line_endings_of_the_file_do_not_matter(): void {
        $builder = self::teamGame()->hit(1000, '#ann', '#cyr');

        $crlf = self::parseText($builder->text("\r\n"));
        $lf = self::parseText($builder->text("\n"));

        self::assertSame(count($crlf->events), count($lf->events));
        self::assertSame(1, self::playersById($lf)['#ann']->hits);
    }

    public function test_bytes_and_text_give_the_same_game(): void {
        $builder = self::teamGame()->hit(1000, '#ann', '#cyr');

        self::assertEquals(
            array_map(static fn ($p) => [$p->name, $p->hits], self::parseBytes($builder->bytes())->players->getAll()),
            array_map(static fn ($p) => [$p->name, $p->hits], self::parseText($builder->text())->players->getAll()),
        );
    }

    public function test_unknown_record_types_are_skipped(): void {
        $game = self::parseText(
            self::teamGame()
                ->raw(";9/future\tcolumn")
                ->raw("9\tsomething\tnew")
                ->hit(1000, '#ann', '#cyr')
                ->text(),
        );

        self::assertSame(1, self::playersById($game)['#ann']->hits);
    }

    public function test_columns_may_be_appended_by_newer_versions(): void {
        $text = str_replace(
            "\tbattlesuit\r\n",
            "\tbattlesuit\tnew-column\r\n",
            self::teamGame()->text(),
        );

        self::assertCount(3, self::parseText($text)->players);
    }

    public function test_game_mode_is_looked_up_in_the_laser_force_system(): void {
        $modes = new GameModeProvider();

        self::parseText(self::teamGame()->text(), $modes);

        self::assertSame(
            [['name' => 'Team mission', 'type' => GameModeType::TEAM, 'system' => 'laserforce']],
            $modes->requests,
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidFiles(): array {
        $valid = static fn (): TdfBuilder => self::teamGame();
        return [
            'empty'                  => ['', 'cannot be parsed'],
            'no mission'             => ["0\t2.004\t8.307\t1-1\r\n", 'cannot be parsed'],
            'unknown entity'         => [$valid()->hit(1000, '#ann', '#nobody')->text(), 'Unknown entity #nobody on line'],
            'unknown entity (score)' => [$valid()->end('#nobody', 1000, 0)->text(), 'Unknown entity #nobody'],
            'unknown team'           => [$valid()->player('#x', 'X', 9)->text(), 'Unknown team 9'],
            'player in neutral team' => [$valid()->player('#x', 'X', 2)->text(), 'has no team'],
            'short entity record'    => [$valid()->raw("3\t0000001\t#x\tplayer")->text(), 'Invalid column count in record type 3'],
            'short event record'     => [$valid()->raw("4\t0000001")->text(), 'Invalid column count in record type 4'],
            'changed column layout'  => [str_replace("time\ttype\tvaries", "type\ttime\tvaries", $valid()->text()), 'Unsupported column layout of record type 4'],
            'team change of target'  => [$valid()->teamChange(1000, '@1', 2, 0)->text(), 'Unknown player @1'],
        ];
    }

    #[DataProvider('invalidFiles')]
    public function test_invalid_files_are_rejected(string $contents, string $message): void {
        $this->expectException(ResultsParseException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote($message, '/') . '/');

        self::parseText($contents);
    }

    public function test_missing_file_is_an_error(): void {
        $this->expectException(FileException::class);

        Parser::create()->setFile(self::FIXTURES . '/missing.tdf');
    }
}
