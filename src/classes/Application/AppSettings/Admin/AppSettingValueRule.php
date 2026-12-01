<?php
/**
 * @package Application
 * @subpackage AppSettings
 */

declare(strict_types=1);

namespace Application\AppSettings\Admin;

use Application\AppSettings\AppSettingWriter;
use Application_Interfaces_Formable;
use HTML_QuickForm2_Element;
use HTML_QuickForm2_Rule_Callback;

/**
 * Binds the typed value validation of {@see AppSettingWriter} to a
 * form: the rule sits on the value element and reads the key element
 * at validation time.
 *
 * @package Application
 * @subpackage AppSettings
 */
class AppSettingValueRule
{
    private AppSettingWriter $writer;

    public function __construct(?AppSettingWriter $writer = null)
    {
        $this->writer = $writer ?? new AppSettingWriter();
    }

    public function applyTo(
        Application_Interfaces_Formable $formable,
        HTML_QuickForm2_Element $keyElement,
        HTML_QuickForm2_Element $valueElement
    ) : HTML_QuickForm2_Rule_Callback
    {
        $writer = $this->writer;

        return $formable->addRuleCallback(
            $valueElement,
            static function (mixed $value, HTML_QuickForm2_Rule_Callback $rule) use ($writer, $keyElement) : bool
            {
                $error = $writer->validateValue(
                    trim((string)$keyElement->getValue()),
                    (string)$value
                );

                if($error === null) {
                    return true;
                }

                $rule->setMessage($error);

                return false;
            },
            ''
        );
    }
}
