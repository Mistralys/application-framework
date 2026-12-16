<?php
/**
 * @package Application
 * @subpackage AppSettings
 */

declare(strict_types=1);

namespace Application\AppSettings\Admin;

use Application\AppSettings\AppSettingWriter;
use Application_Interfaces_Formable;
use DBHelper_Exception;
use HTML_QuickForm2_Element_InputText;
use HTML_QuickForm2_Element_Textarea;

/**
 * The "add / overwrite setting" form of the app settings devel screen:
 * element construction, the typed value validation gate and the write.
 *
 * The form owns the gate: {@see self::process()} writes only when the
 * form is submitted and valid, so a value rejected by
 * {@see AppSettingValueRule} is never stored.
 *
 * It operates on a formable that already has its form created, which
 * keeps it testable without an admin screen.
 *
 * @package Application
 * @subpackage AppSettings
 */
final class AppSettingsEditForm
{
    public const string ELEMENT_KEY = 'key';
    public const string ELEMENT_VALUE = 'value';

    private Application_Interfaces_Formable $formable;
    private AppSettingWriter $writer;
    private ?HTML_QuickForm2_Element_InputText $keyElement = null;
    private ?HTML_QuickForm2_Element_Textarea $valueElement = null;

    public function __construct(Application_Interfaces_Formable $formable, ?AppSettingWriter $writer = null)
    {
        $this->formable = $formable;
        $this->writer = $writer ?? new AppSettingWriter();
    }

    /**
     * Adds the key and value elements and applies the value rule.
     * Safe to call more than once: elements are added on the first call only.
     */
    public function build() : self
    {
        if($this->keyElement !== null && $this->valueElement !== null) {
            return $this;
        }

        $key = $this->formable->addElementText(self::ELEMENT_KEY, t('Data key'));
        $key->addClass('input-block');
        $key->addFilterTrim();
        $this->formable->makeLengthLimited($key, 1, 160);
        $this->formable->makeRequired($key);

        $value = $this->formable->addElementTextarea(self::ELEMENT_VALUE, t('Value'));
        $value->removeClass('input-xxlarge');
        $value->addClass('input-block');
        $value->addFilterTrim();
        $this->formable->makeRequired($value);

        (new AppSettingValueRule($this->writer))->applyTo($this->formable, $key, $value);

        $this->keyElement = $key;
        $this->valueElement = $value;

        return $this;
    }

    public function getKeyElement() : HTML_QuickForm2_Element_InputText
    {
        if($this->keyElement === null) {
            $this->build();
        }

        return $this->keyElement;
    }

    public function getValueElement() : HTML_QuickForm2_Element_Textarea
    {
        if($this->valueElement === null) {
            $this->build();
        }

        return $this->valueElement;
    }

    /**
     * Writes the submitted setting if the form is submitted and valid.
     *
     * Opens no transaction itself: the caller must have one open.
     *
     * @return AppSettingsEditResult|null `null` if the form was not submitted or is invalid; nothing is written then.
     * @throws DBHelper_Exception If no transaction is open (propagated from the writer).
     */
    public function process() : ?AppSettingsEditResult
    {
        if(!$this->formable->isFormValid()) {
            return null;
        }

        $values = $this->formable->getFormValues();
        $key = trim((string)($values[self::ELEMENT_KEY] ?? ''));

        $overwritten = $this->writer->write($key, (string)($values[self::ELEMENT_VALUE] ?? ''));

        return new AppSettingsEditResult($key, $overwritten);
    }
}
