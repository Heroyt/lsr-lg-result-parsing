<?php

declare(strict_types=1);

/**
 * @author Tomáš Vojík <xvojik00@stud.fit.vutbr.cz>, <vojik@wboy.cz>
 */

namespace Lsr\Lg\Results;

use InvalidArgumentException;
use Lsr\Exceptions\FileException;
use Lsr\LaserLiga\PlayerInterface;
use Lsr\LaserLiga\PlayerProviderInterface;
use Lsr\Lg\Results\Interface\GameModeProviderInterface;
use Lsr\Lg\Results\Interface\Models\GameGroupInterface;
use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\Interface\Models\MusicModeInterface;
use Lsr\Lg\Results\Interface\ResultsParserInterface;
use Lsr\Logging\Logger;

/**
 * Abstract base for any result parser class
 *
 * @template G of GameInterface
 * @implements ResultsParserInterface<G>
 */
abstract class AbstractResultsParser implements ResultsParserInterface
{
    /** @var class-string<MusicModeInterface>  */
    public const string MUSIC_CLASS = MusicModeInterface::class;
    /** @var class-string<GameGroupInterface>  */
    public const string GAME_GROUP_CLASS = GameGroupInterface::class;
    /** @var class-string<PlayerInterface>  */
    public const string USER_CLASS = PlayerInterface::class;

    /** @var array<string,string[][]> */
    protected array $matches = [];
    protected string $fileName = '';
    protected string $fileContents = '';
    protected ?int $sourceMtime = null;

    /**
     * @param  PlayerProviderInterface  $playerProvider
     * @param  class-string<G>  $gameClass
     */
    public function __construct(
        protected readonly PlayerProviderInterface $playerProvider,
        protected readonly GameModeProviderInterface $gameModeProvider,
        protected readonly string $gameClass,
        protected readonly ?Logger $logger = null,
    ) {
        if ( ! class_exists($this->gameClass)) {
            throw new InvalidArgumentException('Game class "' . $this->gameClass . '" does not exist');
        }
        if ( ! is_subclass_of($this->gameClass, GameInterface::class)) {
            throw new InvalidArgumentException(
                'Game class "' . $this->gameClass . '" is not a valid game class (must implement GameInterface)',
            );
        }
    }

    /**
     * @return iterable<string>
     */
    public function getFileLines(): iterable {
        $separator = "\r\n";
        $line = strtok($this->getFileContents(), $separator);
        while ($line !== false) {
            yield $line;
            $line = strtok($separator);
        }
    }

    /**
     * @return string
     */
    public function getFileContents(): string {
        return $this->fileContents;
    }

    /**
     * @param  string  $pattern
     *
     * @return string[][]
     */
    public function matchAll(string $pattern): array {
        if (isset($this->matches[$pattern])) {
            return $this->matches[$pattern];
        }
        preg_match_all($pattern, $this->getFileContents(), $matches);
        $this->matches[$pattern] = $matches;
        return $matches;
    }

    /**
     * @param  string  $fileName
     *
     * @return $this
     * @throws FileException
     */
    public function setFile(string $fileName): static {
        if ( ! file_exists($fileName) || ! is_readable($fileName)) {
            throw new FileException('File "' . $fileName . '" does not exist or is not readable');
        }

        $this->fileName = $fileName;

        $contents = file_get_contents($this->fileName);
        if ($contents === false) {
            throw new FileException('File "' . $this->fileName . '" read failed');
        }
        $this->fileContents = mb_convert_encoding($contents, 'UTF-8');
        $mtime = filemtime($this->fileName);
        $this->sourceMtime = is_int($mtime) ? $mtime : null;
        $this->matches = [];
        return $this;
    }

    /**
     * @return $this
     */
    public function setContents(string $contents): static {
        $this->fileContents = $contents;
        $this->sourceMtime = null;
        $this->matches = [];
        return $this;
    }

    public function setSource(string $displayPath, string $contents, ?int $mtime = null): static {
        $this->fileName = $displayPath;
        $this->fileContents = mb_convert_encoding($contents, 'UTF-8');
        $this->sourceMtime = $mtime;
        $this->matches = [];
        return $this;
    }

    public function getSourcePath(): string {
        return $this->fileName;
    }

    public function getSourceBaseName(): string {
        $pathInfo = pathinfo($this->getSourcePath());

        return $pathInfo['filename'];
    }

    public function getSourceMtime(): ?int {
        return $this->sourceMtime;
    }

    /**
     * @param  G  $game
     * @param  array<string, mixed>  $meta
     *
     * @return void
     */
    abstract protected function processExtensions(GameInterface $game, array $meta): void;
}
