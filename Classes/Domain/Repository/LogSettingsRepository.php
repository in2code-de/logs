<?php

declare(strict_types=1);

namespace CoStack\Logs\Domain\Repository;

use CoStack\Logs\Domain\Model\LogSetting;
use CoStack\Logs\Domain\Model\LogSettings;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

class LogSettingsRepository
{
    public function __construct(protected readonly ExtensionConfiguration $extensionConfiguration) {}

    public function load(): LogSettings
    {
        $entries = [];
        $extConf = $this->extensionConfiguration->get('logs');
        // Set to empty array if it was never set
        if (!is_array($extConf['settings'])) {
            $extConf['settings'] = [];
        }
        foreach ($extConf['settings'] as $name => $value) {
            $entries[hash('sha256', $name)] = new LogSetting($name, $value);
        }
        return new LogSettings($entries);
    }

    public function save(LogSettings $logSettings): void
    {
        $entries = [];
        foreach ($logSettings->entries as $logSetting) {
            $entries[$logSetting->name] = $logSetting->value;
        }
        $settings = $this->extensionConfiguration->get('logs');
        $settings['settings'] = $entries;
        $this->extensionConfiguration->set('logs', $settings);
    }
}
