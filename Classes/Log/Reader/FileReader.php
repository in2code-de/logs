<?php

declare(strict_types=1);

namespace CoStack\Logs\Log\Reader;

use CoStack\Logs\Domain\Model\Filter;
use CoStack\Logs\Domain\Model\Log;
use DateTime;
use DateTimeImmutable;
use TYPO3\CMS\Core\Log\LogLevel;
use TYPO3\CMS\Core\Log\Writer\FileWriter;

use function count;
use function explode;
use function fclose;
use function fgets;
use function fopen;
use function json_decode;
use function preg_match;
use function sha1;

use function str_contains;

use function strrpos;

use function substr;

use const JSON_THROW_ON_ERROR;

class FileReader implements Reader
{
    protected readonly string $logFile;

    public function __construct(FileWriter $writer)
    {
        $this->logFile = $writer->getLogFile();
    }

    public static function getDefaultConfigForUniqueKeys(): array
    {
        return [
            'logFile' => '',
            'logFileInfix' => '',
            'defaultLogFileTemplate' => '/log/typo3_%s.log',
        ];
    }

    public function findByFilter(Filter $filter): array
    {
        $logs = [];

        $stream = fopen($this->logFile, 'rb');
        $fullLog = '';
        while ($string = fgets($stream)) {
            $newLog = 1 === preg_match(
                    '/^(?P<date>\w{3}, \d{2} \w{3} \d{4} \d{2}:\d{2}:\d{2} \+\d{4}) \[(?P<level>\w+)\] request="(?P<requestId>\w+)" component="(?P<component>[\w\.]+)":/',
                    $string,
                );
            if (!$newLog || '' === $fullLog) {
                $fullLog .= $string;
            } else {
                $matching = preg_match(
                    '/^(?P<date>\w{3}, \d{2} \w{3} \d{4} \d{2}:\d{2}:\d{2} \+\d{4}) \[(?P<level>\w+)\] request="(?P<requestId>\w+)" component="(?P<component>[\w\.]+)": (?P<message>.*)/s',
                    $fullLog,
                    $matches,
                );
                if (1 !== $matching) {
                    // Something went wrong, ignore it for now, continue with next line
                    $fullLog = $string;
                    continue;
                }

                // Data is optional in log entries.
                // Splitting the message into "message" and "data" is easier and faster than searching "dot star"
                // followed by an optional capturing group (which would require a negative lookahead).
                if (str_contains($matches['message'], ' - {')) {
                    $message = $matches['message'];
                    $lastPos = strrpos($message, ' - {');
                    $matches['message'] = substr($message, 0, $lastPos);
                    $matches['data'] = substr($message, $lastPos + 3);
                }

                $logs[] = new Log(
                    $matches['requestId'],
                    (float)DateTimeImmutable::createFromFormat(DateTime::RFC1123, $matches['date'])->format('u'),
                    $matches['component'],
                    LogLevel::normalizeLevel($matches['level']),
                    $matches['message'],
                    json_decode($matches['data'] ?? '[]', true, 512, JSON_THROW_ON_ERROR)
                );
                $fullLog = $string;
                if (count($logs) >= $filter->getLimit()) {
                    break;
                }
            }
        }
        return $logs;
    }
}
