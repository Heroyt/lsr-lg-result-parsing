# Changelog

## Unreleased

### Fixed

- LaserMaxx scoring stored in a database: `scoring_death_own` received the team hit score (`hitOwn`) instead of the team death score (`deathOwn`). Rows written by earlier versions keep the wrong value; only the game's results file holds the right one.
- LaserMaxx scoring read from a database: the highscore was read from a column that does not exist, so it came back as 0 and the next save stored 0.
- EVO-6: VIP and zombie settings are `on` for the VIP and zombie game types. The consoles write 0 into `VIPSTYLE[0]` and `VAMPIRESTYLE[0]` even then.

## 0.2.0

Applications on `^0.1` do not receive this release; widen the constraint to `^0.2` to adopt it.

### Added

- LaserForce parser for `.tdf` result files: `Lsr\Lg\Results\Laserforce\ResultsParser` (generic over the application's models, like the LaserMaxx parsers), `ResultsGenerator` (writes TDF, used by the tests), the `Tdf` encoding helper and the model interfaces `LaserForcePlayerInterface`, `LaserForceDetailedPlayerInterface`, `LaserForceTeamInterface`, `TargetInterface`, `TargetHitInterface` and `EventInterface`. Player, team and target statistics are computed from the event log by the parser. Format reference: `docs/laserforce-tdf.md`.
- `LaserMaxxStatusReader::read()` with `GameStatus` and `GameStatusState`: reads whether a LaserMaxx results file is loaded, started or finished (and the status times) from its first 16 KiB, without parsing the game.

### Changed

- `LaserForceGameInterface` gains the members the parser fills (targets, events, rounds, target and event classes). It had no implementations.
- The `lang()` fallback, used only when no translator defines `lang()`, honours plural forms and format arguments.

### Fixed

- EVO-5: `SCORING[8]` is the shield power score and `SCORING[9]` the agent (spy) power score; the parser and both generators had them swapped. Results files seen so far use equal values, so stored games are not affected.
- Corrected the documentation of `STYLEX[3]` (ammo as clips), EVO-6 `STYLE[6]` (print cards) and `STYLEFLAGS[23]` (virtual ammo clips).

## 0.1.6

- Allows `lsr/orm` 0.4.
