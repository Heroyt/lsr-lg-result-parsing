<?php

declare(strict_types=1);

namespace Lsr\Lg\Results;

use InvalidArgumentException;
use Lsr\Exceptions\FileException;
use Lsr\Lg\Results\Exception\ResultsParseException;
use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\Interface\ResultsParserInterface;

/**
 * @template-covariant Game of GameInterface
 * @template Parser of ResultsParserInterface<Game>
 */
class ResultsParser
{
    protected string $fileName = '';
    protected string $contents = '';
    protected ?int $sourceMtime = null;

    /** @var Parser|null */
    private ?ResultsParserInterface $parser;

    /**
     * @param array<non-empty-string, Parser> $systems
     */
    public function __construct(
        protected readonly array $systems,
    ) {
        foreach ($this->systems as $system => $parser) {
            /** @phpstan-ignore function.impossibleType */
            if ( ! is_subclass_of($parser, ResultsParserInterface::class)) {
                throw new InvalidArgumentException('Invalid system settings for "' . $system . '"');
            }
        }
    }

    /**
     * Parse a given game file
     *
     * @return Game
     * @throws ResultsParseException|FileException
     */
    public function parse(): GameInterface {
        return $this->findParser()->parse();
    }

    /**
     * @return Parser
     * @throws ResultsParseException|FileException
     */
    private function findParser(): ResultsParserInterface {
        if ( ! isset($this->parser)) {
            foreach ($this->systems as $parser) {
                if ($parser::checkFile($this->fileName, $this->contents)) {
                    $this->parser = $parser;
                    if ( ! empty($this->contents)) {
                        $this->parser->setSource($this->fileName, $this->contents, $this->sourceMtime);
                    } elseif ( ! empty($this->fileName)) {
                        $this->parser->setFile($this->fileName);
                    } else {
                        $this->parser->setContents($this->contents);
                    }
                    return $this->parser;
                }
            }
            throw new ResultsParseException('Cannot find parser for given results file: ' . $this->fileName);
        }
        return $this->parser;
    }

    /**
     * @return $this
     *@throws FileException
     */
    public function setFile(string $fileName): ResultsParser {
        if ( ! file_exists($fileName) || ! is_readable($fileName)) {
            throw new FileException('File "' . $fileName . '" does not exist or is not readable');
        }
        $this->fileName = $fileName;
        $this->contents = '';
        $this->sourceMtime = null;
        $this->parser = null;
        return $this;
    }

    /**
     * @return $this
     */
    public function setContents(string $contents): ResultsParser {
        return $this->setSource('', $contents);
    }

    /**
     * @return $this
     */
    public function setSource(string $displayPath, string $contents, ?int $mtime = null): ResultsParser {
        $this->fileName = $displayPath;
        $this->contents = $contents;
        $this->sourceMtime = $mtime;
        $this->parser = null;
        return $this;
    }
}
