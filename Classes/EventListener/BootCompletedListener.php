<?php

declare(strict_types=1);

namespace CoStack\Logs\EventListener;

use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Utility\ArrayUtility;

use function is_array;

class BootCompletedListener
{
    public function __construct(
        protected readonly ExtensionConfiguration $extensionConfiguration,
    ) {}

    public function __invoke(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['LOG_BACKUP'] = $GLOBALS['TYPO3_CONF_VARS']['LOG'];
        $settings = $this->extensionConfiguration->get('logs', 'settings');

        // Not an array in case no settings were set since installation. Safe to skip.
        if (!is_array($settings)) {
            return;
        }

        foreach ($settings as $path => $level) {
            if ($level === '_none') {
                continue;
            }
            if ($path === 'global') {
                $path = 'writerConfiguration';
            } else {
                $path .= '.writerConfiguration';
            }
            $writerConfig = ArrayUtility::getValueByPath($GLOBALS['TYPO3_CONF_VARS']['LOG'], $path, '.');
            $oldWriters = [];
            foreach ($writerConfig as $writers) {
                foreach ($writers as $writer => $options) {
                    $oldWriters[$writer] = $options;
                }
            }
            $GLOBALS['TYPO3_CONF_VARS']['LOG'] = ArrayUtility::setValueByPath(
                $GLOBALS['TYPO3_CONF_VARS']['LOG'],
                $path,
                [$level => $oldWriters],
                '.',
            );
        }
    }
}
