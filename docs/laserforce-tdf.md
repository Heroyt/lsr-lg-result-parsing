# LaserForce TDF result files

Reference of the result file the LaserForce console software writes after every mission (`*.tdf`), as the library's
parser (`Lsr\Lg\Results\Laserforce\ResultsParser`) reads it. The vendor publishes no specification: everything here was
derived from **46 real result files** of one arena (program version `8.307`, file version `2.004`, 2022-05-30 to
2022-06-12, 11 mission types) and from the SQL Server schema of the console database. The counts in the tables are
"evidence": how often a thing occurs in those 46 files. Anything that is a guess is marked as such and repeated in
[Open questions](#open-questions).

## File

| Property     | Value                                                                                                     |
|--------------|-----------------------------------------------------------------------------------------------------------|
| Encoding     | UTF-16LE with BOM (`FF FE`) in all 46 files; the text has Czech diacritics and `★` in event texts          |
| Lines        | `CRLF`, a final `CRLF`, no empty lines                                                                    |
| Records      | one per line, columns separated by a tab; the first column is the record type (`0` - `8`)                 |
| Headers      | lines starting with `;`: `;N/name<TAB>column<TAB>column...` declare the columns of record type `N`        |
| Order        | records are ordered by time; a header line is written just before the first record of its type            |
| Time         | integer **milliseconds** since the mission start, zero padded to 7 digits (`0000106`)                      |
| Name length  | player names and battlesuit names have at most 15 characters                                              |

The first line is always `;0/info...`, which is what the library uses to detect the format (the content, not the file
name). The parser also reads UTF-16BE, UTF-8 with or without BOM and LF line endings, which the vendor does not write.

Header lines are validated: the columns the parser knows must be a prefix of the declared ones, so a newer program
version may append columns, but a changed layout is an error. Record types the parser does not know are skipped.

## Record types

| Type | Name           | Columns after the type                                                                 | Count (46 files) |
|------|----------------|----------------------------------------------------------------------------------------|------------------|
| `0`  | `info`         | `file-version program-version centre`                                                  | 46 (one per file) |
| `1`  | `mission`      | `type desc start duration penalty`                                                     | 46 (one per file) |
| `2`  | `team`         | `index desc colour-enum colour-desc colour-rgb`                                        | 236               |
| `3`  | `entity-start` | `time id type desc team level category battlesuit`                                     | 802               |
| `4`  | `event`        | `time type varies...`                                                                  | 157 067           |
| `5`  | `score`        | `time entity old delta new`                                                            | 43 846            |
| `6`  | `entity-end`   | `time id type score`                                                                   | 802               |
| `7`  | `sm5-stats`    | `id` and 23 counters, see [Space Marines counters](#7sm5-stats)                        | 18 (4 files)      |
| `8`  | `team-change`  | `time entity old-team new-team`                                                        | 669 (7 files)     |

Every file has exactly one `0` and `1` record, a team list, one `3` and one `6` record per entity, and a start (`0100`)
and an end (`0101`) event. Files have no `5` records when nobody scored (2 files) and no `7`/`8` records in most missions.

### `0/info`

`file-version` (`2.004`), `program-version` (`8.307`) and `centre` (an id of the arena in the vendor's licensing). The
library keeps them in the game meta (`fileVersion`, `programVersion`, `centre`); the `centre` of the committed fixtures
is replaced by `1-1`.

### `1/mission`

| Column     | Meaning                                                                                              |
|------------|------------------------------------------------------------------------------------------------------|
| `type`     | The mission type number: selects the rules, several missions share one number ([table](#mission-types)) |
| `desc`     | The mission's name as the operator sees it, e.g. `LaserBall Classic`; the library uses it as the mode name |
| `start`    | `YYYYMMDDHHMMSS`, local time of the console (no zone)                                                |
| `duration` | planned length in ms: `720000` (12 min) in 45 files, `480000` (8 min) in one                         |
| `penalty`  | score penalty of the mission: `-1000` in all missions but LaserBall (`0`); meaning unknown            |

The real end of the mission is the time of the `0101` event; it is the planned duration (within 25 ms) in 38 of 46
files and earlier in 8 (Space Marines 3 times, LaserBall 2, Gladiator, Highlander, Zombie Apocalypse).

### `2/team`

The team list of the mission definition, **not** of the game: all teams are listed, also those nobody plays in
(`Space Marines 5` has 9 teams, 2 or 3 with players). The last team is the **neutral** team (`Neutrální`, colour `0`
`None`); it owns the targets and never has players. Teams are numbered from 0 in the order of the list, the neutral team
has the highest number.

| `colour-enum` | `colour-desc`  | `colour-rgb` | Files with a team of the colour |
|---------------|----------------|--------------|---------------------------------|
| 0             | None           | `#808080`    | 46 (the neutral team)           |
| 1             | Red            | `#FF0000`    | 28                              |
| 2             | Green          | `#40FF00`    | 30                              |
| 3             | Yellow         | `#FFFF00`    | 14                              |
| 4             | Blue           | `#4060FF`    | 29                              |
| 5             | Aqua           | `#00FFFF`    | 12                              |
| 7             | White          | `#FFFFFF`    | 13                              |
| 8             | Orange         | `#FF9000`    | 12                              |
| 9             | Pink           | `#FF10B0`    | 28                              |
| 10            | Black          | `#808080`    | 1 (Snipers)                     |
| 11            | Fire           | `#FF5000`    | 13 (solo missions, Zombie, Gladiator) |
| 12            | Ice            | `#00A0DD`    | 5                               |
| 13            | Earth          | `#A0FF00`    | 2 (Gladiator)                   |
| 14            | Crystal        | `#FF00FF`    | 2 (Gladiator)                   |
| 16            | Invisible 1    | `#303030`    | 1 (Baba)                        |

(6 and 15 were not seen.) Team names (`desc`) are free text of the mission definition, in Czech or English
(`Červení`, `Red Team`, `Fire Survivors`, `Players`).

**Solo or team mission.** A solo ("individual") mission has exactly one team besides the neutral one (`Players`, 12 of
46 files: Level Up Bonusy Individual, Shadows, Rocket Master, Baba, Highlander, Snipers, Revolver). The library treats a
mission with at most one team of colour other than `0` as solo (`GameModeType::SOLO`).

### `3/entity-start`, `6/entity-end`

An *entity* is everything that takes part in the game: `type` is `player` (531) or `standard-target` (271); no other
types were seen. All records of other entities than `player` are modelled as targets by the library.

| Column       | Meaning                                                                                                          |
|--------------|------------------------------------------------------------------------------------------------------------------|
| `time`       | when the entity joined: 1-22 ms at the start; later for players that joined during the game (11 of 531 players, up to 280 s) |
| `id`         | `#` + 5 alphanumerics (6 for 15 players: 6 alphanumerics) for players, `@` + 2 digits for targets. Unique in the file. The player id is a member/pack id of the console, it is **personal data** |
| `type`       | `player` or `standard-target`                                                                                    |
| `desc`       | the player's name (max 15 chars); for targets the target's name (`Růžový terč`)                                  |
| `team`       | team index at the start of the game                                                                               |
| `level`      | start level: `0` for 505 of 531 players; 1-8 in Level Up, Revolver, Zombie and Gladiator missions                |
| `category`   | `0` for all targets and 478 of 531 players; the role in Space Marines (`1` captain, `2` scout, `3` heavy, `4` medic, `5` ammo); 1-2 in Zombie (meaning unknown) |
| `battlesuit` | the character name of the unit ("battlesuit") the player used (`Homer Simpson`-like); for targets the target's name |

The two Space Marines test files (`Space Marines 5Z`) have entities of type `player` with ids `@50` and `@54`: units
without a member, so the prefix of an id does not tell the type.

`6/entity-end`: `time id type score`. Every entity has exactly one end record; `score` is the **final score**, it equals
the sum of the entity's `5` deltas and the `new` value of its last `5` record in all 802 entities. Targets always end
with score 0.

| `type` | Entity count | Observed meaning                                                                                       |
|--------|--------------|--------------------------------------------------------------------------------------------------------|
| `02`   | 454 players, 258 targets | still in the game at the end of the mission (end time = mission end)                   |
| `04`   | 64 players   | eliminated (out of lives) earlier: Space Marines, Gladiator, Highlander; the time is the elimination  |
| `01`   | 13 players, 13 targets | Space Marines when the mission ended early (end time = end - 1 ms); one player of Highlander and one of Shadows that left the game early (-618 s and -107 s) - guess |

### `4/event`

`time type varies...`. `type` is a four-digit hexadecimal event code. The `varies` columns are, in this order and all
optional: the **subject** (an entity id, a team name or a free text), the **verb text** (written with a leading and a
trailing space, e.g. ` trefil `), the **object** (an entity id, a rank, a team name). Event texts are part of the mission
definition and not translated consistently: `trefil` (Czech) and `passes to` (English) occur in the same file.

**The meaning of a code depends on the mission.** Codes `0100`-`0B00` mean the same in all missions; `1100`-`1109` are
reused by each mission for different actions (verified by their texts). See [Event codes](#event-codes).

Several events can have the same time (events of one trigger pull); the order in the file is meaningful and kept.

### `5/score`

`time entity old delta new`: the entity's score changed. `old + delta = new` in all 43 846 records; `new` of the last
record is the final score. Typical deltas: `+100`/`-20` for a hit/being hit (Space Marines, Domination), `+501` for a
destroyed target, `+500` - `+6105` for a rocket kill, `+202` every ~2 s for a held beacon (a periodic score, not tied to
an event), `-50` for a friendly hit.

**Relation to events.** A score record is written *right before* the event that caused it, with the same time or one
millisecond earlier (42 866 of 43 846 records = 98 %, measured on the records directly followed by an event of their
entity); the periodic scores and a few others (2 %) belong to no event. The library attaches the score records directly
before an event, at most 1 ms earlier, to the event as `score1` (first entity of the event) and `score2` (second entity);
other score records are not kept per event. The final score always comes from the `6` record.

### `7/sm5-stats`

Written after the end record of every player in Space Marines files (4 files, 18 rows): counters of the unit itself.
Columns after `id`: `shotsHit shotsFired timesZapped timesMissiled missileHits nukesDetonated nukesActivated nukeCancels
medicHits ownMedicHits medicNukes scoutRapid lifeBoost ammoBoost livesLeft shotsLeft penalties shot3Hit ownNukeCancels
shotOpponent shotTeam missiledOpponent missiledTeam`. They are kept as `Sm5Stats`.

Against the statistics derived from the event log (14 players of the 2 files with real players):
`shotOpponent` = hits on opponents, `shotTeam` = hits on teammates and `timesZapped` = times hit match for all 14
players. `shotsHit` and `shotsFired` do **not** match the event log (probably the unit also counts the shots at
teammates for lives and ammo and rapid fire: 34 vs 17 hits, 82 vs 70 shots for one player).

### `8/team-change`

`time entity old-team new-team`: a player moved to another team (Colour Conquest: 74, 62, 252 and 263 records; Zombie
Apocalypse: 2, 3 and 13: a zombie hit changes the team). In Colour Conquest the file starts with changes at 89 ms - 1 s
that spread the players over the teams, and `1100` events with the text `se změnil na X tým` (177 of 252 changes in a
file) name the new team. The entity-start `team` is the team *before* these changes.

## Mission types

| `type` | Missions seen in the files (file count)                                                            | Name in the library             |
|--------|---------------------------------------------------------------------------------------------------|---------------------------------|
| 5      | Space Marines 5 (2), Space Marines 5Z (2 test files of two units)                                  | `MissionType::SPACE_MARINES`    |
| 6      | Highlander (2)                                                                                     | `HIGHLANDER`                    |
| 7      | Domination 1 (2), Domination 3, Level Up Tymy (4), Level Up Bonusy Tymy (3), Level Up Bonusy Individual (2) | `STANDARD`              |
| 9      | Gladiator Tymy (2)                                                                                 | `GLADIATOR`                     |
| 11     | Baba (2)                                                                                           | `BABA`                          |
| 14     | Revolver (named `Revover Individual` in the file)                                                  | `REVOLVER`                      |
| 16     | Rocket Master (2), Shadows Individual (2)                                                          | `ROCKETS`                       |
| 24     | Zombie Apocalypse (2), Zombie Apocalypse Dark                                                       | `ZOMBIE`                        |
| 25     | Snipers                                                                                            | `SNIPERS`                       |
| 27     | Colour Conquest, Colour Conquest 8 (3)                                                             | `COLOUR_CONQUEST`               |
| 28     | LaserBall Classic (5), LaserBall Classic 5s (3), LaserBall Mayhem (3)                              | `LASERBALL`                     |

The names are the library's, derived from the missions seen; the vendor's numbering is not published.

## Event codes

"Files" is the number of files the code occurs in. `P` = player, `T` = target; the shape is the kind of the subject and
object columns. The last column is the library's `EventType` (`getForType()`), which the parser uses to derive the
statistics. Types of the missions: see above.

| Code   | Count   | Files | Missions (type)            | Shape   | Text(s)                                  | `EventType`                 |
|--------|---------|-------|----------------------------|---------|------------------------------------------|-----------------------------|
| `0100` | 46      | 46    | all                        |         | `* Začátek Mise *`                       | `START`                     |
| `0101` | 46      | 46    | all                        |         | `* Konec Mise *`                         | `END`                       |
| `0201` | 101 213 | 42    | all but Snipers (25)       | P       | ` misses` - a shot that hit nothing      | `MISS`                      |
| `0202` | 8       | 2     | 5, 9                       | P T     | ` minul ` - a shot at a target missed    | `TARGET_MISS`               |
| `0203` | 119     | 2     | 5                          | P T     | ` trefil ` - a target was hit            | `TARGET_HIT`                |
| `0204` | 1 072   | 17    | 5, 7, 27, 9, 14, 11, 6     | P T     | ` zničil ` - a target was destroyed      | `TARGET_DESTROYED`          |
| `0205` | 14 041  | 18    | 5, 7, 24, 11               | P P     | ` trefil ` - a player hit another        | `HIT`                       |
| `0206` | 14 988  | 29    | 5, 7, 27, 25, 14, 24, 9, 6, 16 | P P | ` trefil ` (` vypnul ` in Snipers)       | `HIT`                       |
| `0208` | 68      | 4     | 7 (Level Up Tymy), 9       | P P     | ` trefil ` - a hit on a teammate         | `HIT_OWN`                   |
| `0300` | 11 524  | 21    | 16 (8 732), 11, 6, ...     | P P / P T | ` zaměřuje ` - rocket lock on          | `TARGETS`                   |
| `0301` | 46      | 2     | 16                         | P T     | ` minul ` - a rocket missed a target     | `ROCKET_MISS`               |
| `0303` | 144     | 5     | 16, 6, 5                   | P T     | ` zničil ` - a rocket destroyed a target | `TARGET_ROCKET_DESTROYED`   |
| `0306` | 3 915   | 18    | 16, 11, 6, 7, 9, 24        | P P     | ` raketnul ` (` označil ` in Baba)       | `ROCKET`                    |
| `0400` | 679     | 16    | 7, 9, 11                   | P       | ` aktivuje samopal` - machine gun        | `MACHINE_GUN`               |
| `0402` | 286     | 12    | 7                          | P       | ` aktivuje nezranitelnost`               | `INVINCIBILITY`             |
| `0404` | 82      | 7     | 7, 5                       | P       | ` aktivuje atomovku` - nuke armed        | `NUKE_START`                |
| `0405` | 44      | 6     | 7, 5                       | P       | ` odpálil atomovku` - nuke detonated     | `NUKE`                      |
| `0408` | 48      | 2     | 7 (Level Up Tymy)          | P       | ` aktivuje odplatu` - payback            | `PAYBACK`                   |
| `0409` | 45      | 2     | 6                          | P       | ` aktivuje reset`                        | `RESET`                     |
| `040A` | 21      | 2     | 6                          | P       | ` aktivuje štít`                         | `SHIELD`                    |
| `0500` | 188     | 4     | 5 (151), 25 (37)           | P P / T P | ` doplnil ` - lives given; ` nabíjí se ` in Snipers (a target recharges the player) | `ADD_LIVES` |
| `0502` | 77      | 3     | 5                          | P P / T P | ` doplnil ` - ammo given               | `ADD_AMMO`                  |
| `0510` | 4       | 1     | 5                          | P       | ` doplnil tým` - lives for the team      | `ADD_TEAM_LIVES`            |
| `0512` | 10      | 1     | 5                          | P       | ` doplnil tým` - ammo for the team       | `ADD_TEAM_AMMO`             |
| `0600` | 4       | 1     | 16 (Rocket Master)         | P       | ` je potrestán ` - punished              | `PUNISHED`                  |
| `0900` | 582     | 29    | most                       | P       | ` získal trofej!` - achievement          | `ACHIEVEMENT`               |
| `0B00` | 795     | 8     | 7 (Domination, Level Up Bonusy) | P  | ` sebral maják` - took a beacon          | `BEACON`                    |
| `0E00` | 419     | 9     | 7 (Level Up)               | P + rank | ` je povýšen na ` + `Trooper`, `Gunner`, `Captain`, `Starlord`, `Lasermaster`, `Laser Elite`, `Laser Maniac`, `Legend` | `LEVEL_UP` |
| `1100` | 856     | 21    | 28: 275, 27: 442, 11: 87, 24: 43, 14: 9 | P P / P | LaserBall `passes to`; Colour Conquest `se změnil na <team>`; Baba `měl babu moc dlouho`; Zombie `nakazil`; Revolver `nemá náboje` | `MODE_ACTION_1` |
| `1101` | 388     | 20    | 28: 69, 27: 94, 11: 99, 16: 99, 24: 18, 14: 9 | P / team | LaserBall `scores!`; Colour Conquest `<team> je eliminován`; Baba `má babu`; Shadows `přepnul na střelbu`; Zombie `se stal Zombíkem!`; Revolver `je doplněn` | `MODE_ACTION_2` |
| `1102` | 265     | 9     | 28: 125, 16: 123, 27: 17  | P T / P / team | LaserBall Mayhem `scores at` a target; Shadows `přepnul na rakety`; Colour Conquest `<team> vyhrál!!` | `MODE_ACTION_3` |
| `1103` | 891     | 11    | 28                         | P P     | `steals from`                            | `MODE_ACTION_4`             |
| `1104` | 3 537   | 14    | 28: 3 513, 24: 24          | P P     | LaserBall `blocks`; Zombie `používá lék` | `MODE_ACTION_5`             |
| `1105` | 150     | 13    | 28: 108, 24: 42            |         | LaserBall `★ Round Start ★`; Zombie `sbírá lék` | `MODE_ACTION_6`      |
| `1106` | 100     | 11    | 28                         |         | `★ Round End ★`                          | `MODE_ACTION_7`             |
| `1107` | 266     | 11    | 28                         | P       | `gets the ball`                          | `MODE_ACTION_8`             |
| `1108` | 1       | 1     | 28                         | team    | `<team> ran out of time`                 | `MODE_ACTION_9`             |
| `1109` | 99      | 11    | 28                         | P P     | `clears to`                              | `MODE_ACTION_10`            |

The `1100`-`1109` statistics are only derived for LaserBall (mission type 28); for the other missions the events are kept
in the log with their text.

### Hits, teams and friendly fire

`0205`/`0206` are hits with the same texts; `0208` is the hit of a **teammate**. In team missions (more than one team
of players) a `0205`/`0206` between two players of the *same current team* is a friendly hit as well: its delta is
negative for the shooter (`-100` in Space Marines and Zombie), and the unit's own counters of Space Marines (`shotTeam`)
confirm it (no mismatch in 14 players). The team is the team of the entity record, changed by the `8/team-change` records read so
far. In solo missions all players share a team and every `0205`/`0206` hit is a normal hit.

## What the library derives

The parser sets, per player: `score` (from the `6` record), `shots`, `hits`, `deaths`, `hitsOwn`/`hitsOther`,
`deathsOwn`/`deathsOther`, `accuracy` (`round(100 * hits / shots)`), the hit matrix (`addHits`), `level` (start level plus
`0E00` events), `role` (Space Marines only), the counters of rockets, powers, beacons, lives/ammo, punishments, targets
(`addTargetHits`, `addTargetDestroyed`), the LaserBall counters, and per team the sum of the scores of its players.

| Event                    | Effect                                                                                           |
|--------------------------|--------------------------------------------------------------------------------------------------|
| `HIT`, `HIT_OWN` (P P)   | shooter `shots`, `hits`, `hitsOther`/`hitsOwn`, hit matrix; victim `deaths`, `deathsOther`/`deathsOwn` |
| `HIT` (P T), `TARGET_HIT`| `shots`, `targetHitsCount`, target hit                                                           |
| `TARGET_DESTROYED`       | `shots`, `targetsDestroyedCount`, destroyed target                                               |
| `TARGET_ROCKET_DESTROYED`| `targetsDestroyedCount`, destroyed target (a rocket is no shot)                                  |
| `MISS`, `TARGET_MISS`    | `shots`                                                                                          |
| `TARGETS` / `ROCKET_MISS`| `rocketTargetCount` / `rocketMissCount`                                                          |
| `ROCKET` (P P)           | `rocketCount`, a hit without a shot; victim also `rocketDeathCount`                              |
| `ROCKET` (P T)           | `rocketCount`, `targetHitsCount`, target hit                                                     |
| `LEVEL_UP`, `PUNISHED`, `BEACON`, powers, `ADD_*` | the matching counter                                                    |
| LaserBall pass / clear   | `shots`, `passes` / `clears` of the thrower, `ballGot` of the receiver                           |
| LaserBall goal (`1101`, `1102`) | `shots`, `goals`                                                                          |
| LaserBall steal (`1103`) | a hit (`shots`, `hits`) and `steals` of the stealer; victim `deaths`, `lost`                     |
| LaserBall block (`1104`) | a hit on the ball carrier                                                                        |
| LaserBall gets the ball  | `ballGot`; round start (`1105`) increments the game's `rounds`                                    |

Deviations from the (older) event processing of LAC's `Event::process()`, which the models were written for:

- a hit between players of one team is an own hit by the team state, not only by the code `0208`;
- `TARGET_MISS` (`0202`) is a missed shot, not a rocket miss; a rocket does not count as a shot and `rocketCount` is
  incremented once (LAC increments it twice for a rocket hit on a player);
- the `1102` goal of LaserBall Mayhem (a score at a target) counts as a goal (the player's score equals the number of
  goals in all 11 LaserBall files only with it).

### Verified invariants (all 46 files)

- `sum(deltas of the 5 records of an entity) = new of the last 5 record = score of its 6 record` (802 entities);
- in each file the sum of `hits` over players = the sum of `deaths` = the sum of the hit matrix;
- LaserBall: the final score of every player = `goals` (11 files);
- Space Marines: `shotOpponent`, `shotTeam`, `timesZapped` of the unit = `hitsOther`, `hitsOwn`, `deaths` (14 players);
- generated files parse back into the same game (the library's generator, 46 files);
- the 46 files parse in 0.5 s in total.

## Interfaces in the library

The parser is generic over the application's models, like the LaserMaxx parsers; it is abstract (the application
implements `processExtensions()`) and creates the models through the game's `playerClass`, `teamClass`, `targetClass`
and `eventClass`. New interfaces in `Lsr\Lg\Results\Laserforce`:

- `LaserForceGameInterface` (rounds, normal team count, targets, events, `addEvent()`, `addTarget()`);
- `LaserForceTeamInterface` (team `index`; `color` is the vendor's colour number);
- `LaserForcePlayerInterface` (identifier, level, category, role, hit and death counters, rockets, powers, LaserBall,
  events, target hits) and the optional `LaserForceDetailedPlayerInterface` (battlesuit, start/end time, end type,
  `Sm5Stats`);
- `TargetInterface`, `TargetHitInterface`, `EventInterface`;
- value types `EventType`, `PlayerRole`, `TargetHitType`, `TeamColour`, `MissionType`, `PowerCount`, `LaserBallCounts`,
  `Sm5Stats`; `TargetCollection`.

The game meta gets `fileVersion`, `programVersion`, `centre`, `missionType`, `scorePenalty`, `duration` (planned, ms),
`endTime` (real, ms) and `teams` (the team list of the file, as written).

`ResultsGenerator` writes a TDF file from a game model (a game that was parsed or built by hand).

## Open questions

1. `0205` vs `0206`: both are "A hit B" and both occur in Space Marines, Domination, Level Up and Zombie missions with
   the same deltas for the shooter. `0205` is the only hit code of Baba (10 799 hits); `0206` is the only one in Colour
   Conquest, Gladiator, Highlander, Snipers, Revolver and Shadows. In Zombie the 310 `0205` hits give no points while
   the 1 375 `0206` hits give +100. The library handles them alike; the difference is unknown.
2. The `type` of `6/entity-end`: `01` is guessed (see above).
3. The `penalty` column of the mission (`-1000`, `0` for LaserBall): where it is applied is not visible in the scores.
4. `category` outside Space Marines (1 and 2 in Zombie missions) and the start `level` of Revolver/Zombie/Gladiator
   players are not understood; only the Space Marines roles are decoded.
5. Which team a player *is* in at the end of Colour Conquest/Zombie: the library keeps the team of the entity record on
   the player and exposes the changes as events.
6. Missing mission types: only 11 of the console's missions were played; other `type` numbers and event codes will
   appear. Unknown event codes are kept (`type` null) without statistics, unknown entity types are modelled as targets.
7. `0306` ` označil ` in Baba (marked a player, the victim loses 60-100 points) is treated as a rocket hit.
8. The `standard-target` entities are bases (Space Marines), goals (LaserBall), beacons and recharge stations (Snipers);
   the file does not tell which, only the name.
9. Time zone of the `start` column: not in the file; the library reads it in the PHP default zone.
