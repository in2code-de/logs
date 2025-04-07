<?php

declare(strict_types=1);

namespace CoStack\Logs\ViewHelpers\Form;

use DateTimeInterface;
use TYPO3\CMS\Core\Imaging\Icon;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Fluid\ViewHelpers\Form\AbstractFormFieldViewHelper;

use function array_unique;
use function class_exists;
use function htmlspecialchars;
use function json_encode;

class DateTimePickerViewHelper extends AbstractFormFieldViewHelper
{
    protected $tagName = 'input';
    protected ?IconFactory $iconFactory = null;

    /**
     * @noinspection PhpUnused
     */
    public function injectIconFactory(IconFactory $iconFactory): void
    {
        $this->iconFactory = $iconFactory;
    }

    public function render(): string
    {
        $pageRenderer = GeneralUtility::makeInstance(PageRenderer::class);
        $pageRenderer->addInlineSetting('FormEngine', 'formName', 'filter');

        $name = $this->getName();
        $this->registerFieldNameForFormTokenGeneration($name);
        $this->setRespectSubmittedDataValue(true);

        $this->tag->addAttribute('type', 'text');
        $classes = GeneralUtility::trimExplode(' ', $this->tag->getAttribute('class') ?? '');
        $classes[] = 'form-control';
        $classes[] = 'form-control-clearable';
        $classes[] = 't3js-clearable';
        $classes[] = 't3js-datetimepicker';
        $this->tag->addAttribute('class', implode(' ', array_unique($classes)));
        $this->tag->addAttribute('data-input-type', 'datetimepicker');
        $this->tag->addAttribute('data-date-type', 'datetime');
        $this->tag->addAttribute('data-formengine-validation-rules', json_encode([]));
        $this->tag->addAttribute(
            'data-formengine-input-params',
            json_encode(['field' => $name, 'evalList' => 'date']),
        );
        $this->tag->addAttribute('data-formengine-input-name', $name);

        $value = $this->getValueAttribute();

        if ($value instanceof DateTimeInterface) {
            $value = $value->format(DateTimeInterface::ATOM);
            $this->tag->addAttribute('value', $value);
        }

        $this->addAdditionalIdentityPropertiesIfNeeded();
        $this->setErrorClassAttribute();

        $tagContent = $this->tag->render();

        $htmlSafeValue = htmlspecialchars((string) $value ?? 0);
        $languageService = $this->getLanguageService();
        $id = $this->tag->getAttribute('id');
        $datepickerLabel = $languageService->sL('LLL:EXT:core/Resources/Private/Language/locallang_core.xlf:labels.datepicker.label');
        $buttonAriaLabelEscaped = htmlspecialchars($datepickerLabel);
        $html = [];
        $html[] = $tagContent;
        $html[] = '<input type="hidden" name="' . $name . '" value="' . $htmlSafeValue . '" />';
        $html[] = '<button class="btn btn-default" aria-label="' . $buttonAriaLabelEscaped . '" type="button" data-global-event="click" data-action-focus="#' . $id . '">';
        $iconSize = class_exists(IconSize::class) ? IconSize::SMALL : Icon::SIZE_SMALL;
        $html[] = $this->iconFactory->getIcon('actions-edit-pick-date', $iconSize)->render();
        $html[] = '</button>';
        return implode("\n", $html);
    }

    protected function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
