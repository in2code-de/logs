<?php

declare(strict_types=1);

namespace CoStack\Logs\Controller;

use CoStack\Logs\Domain\Model\LogSetting;
use CoStack\Logs\Domain\Model\LogSettings;
use CoStack\Logs\Domain\Repository\LogSettingsRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LogLevel;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

use function array_merge;
use function array_pop;
use function hash;
use function implode;

class SettingsController extends ActionController
{
    use ModuleTemplate;

    public const LOG_LEVELS = [
        LogLevel::DEBUG => LogLevel::DEBUG,
        LogLevel::INFO => LogLevel::INFO,
        LogLevel::NOTICE => LogLevel::NOTICE,
        LogLevel::WARNING => LogLevel::WARNING,
        LogLevel::ERROR => LogLevel::ERROR,
        LogLevel::CRITICAL => LogLevel::CRITICAL,
        LogLevel::ALERT => LogLevel::ALERT,
        LogLevel::EMERGENCY => LogLevel::EMERGENCY,
    ];

    public function __construct(protected readonly LogSettingsRepository $logSettingsRepository) {}

    public function showAction(): ResponseInterface
    {
        $configuredLogValues = $this->getCurrentLogValues($GLOBALS['TYPO3_CONF_VARS']['LOG_BACKUP'], []);
        $effectiveLogValues = $this->getCurrentLogValues($GLOBALS['TYPO3_CONF_VARS']['LOG'], []);

        $moduleTemplate = $this->createModuleTemplate();
        $moduleTemplate->assign('logSettings', $this->logSettingsRepository->load());
        $moduleTemplate->assign('configuredLogValues', $configuredLogValues);
        $moduleTemplate->assign('effectiveLogValues', $effectiveLogValues);
        $moduleTemplate->assign('logLevels', array_merge(['_none' => 'do not change'], self::LOG_LEVELS));
        return $moduleTemplate->renderResponse('Settings/Show');
    }

    public function updateAction(array $logSettings): ResponseInterface
    {
        $entries = [];
        $effectiveLogValues = $this->getCurrentLogValues($GLOBALS['TYPO3_CONF_VARS']['LOG'], []);
        foreach ($effectiveLogValues as $key => $entry) {
            if (isset($logSettings['entries'][$key])) {
                $entries[$key] = new LogSetting($entry['name'], $logSettings['entries'][$key]['value']);
            }
        }
        $logSettings = new LogSettings($entries);
        $this->logSettingsRepository->save($logSettings);
        return $this->redirect('show');
    }

    protected function getCurrentLogValues($config, array $path, array $result = []): array
    {
        foreach ($config as $key => $value) {
            if ($key === 'writerConfiguration') {
                if (empty($path)) {
                    $path = ['global'];
                }
                $result[hash('sha256', implode('.', $path))] = [
                    'name' => implode('.', $path),
                    'value' => $this->getLowestLogLevel($value),
                ];
                if ($path === ['global']) {
                    $path = [];
                }
            } else {
                $path[] = $key;
                $result = $this->getCurrentLogValues($value, $path, $result);
                array_pop($path);
            }
        }
        return $result;
    }

    protected function getLowestLogLevel(array $logConfigs): ?string
    {
        foreach (self::LOG_LEVELS as $logLevel) {
            if (isset($logConfigs[$logLevel])) {
                return $logLevel;
            }
        }
        return null;
    }
}
