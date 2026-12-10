<?php

declare(strict_types=1);

namespace AppFrameworkTestClasses\Stubs\SystemMails;

use AppLocalize\Localization;
use ReflectionProperty;

/**
 * Runs a callback with no application locale selected, reproducing the
 * early-boot state in which `t()` throws. Both localization statics are
 * restored in a `finally` block, so no state leaks into later tests.
 *
 * Relies on reflection over the protected statics `Localization::$selected`
 * and `Localization::$translator`.
 */
class NoLocaleScope
{
    /**
     * @param callable $callback
     * @return mixed The callback's return value.
     */
    public static function run(callable $callback)
    {
        $selected = new ReflectionProperty(Localization::class, 'selected');
        $translator = new ReflectionProperty(Localization::class, 'translator');

        $savedSelected = $selected->getValue();
        $translatorWasSet = $translator->isInitialized();
        $savedTranslator = $translatorWasSet ? $translator->getValue() : null;

        try
        {
            $selected->setValue(null, array());
            $translator->setValue(null, null);

            return $callback();
        }
        finally
        {
            $selected->setValue(null, $savedSelected);

            if($translatorWasSet) {
                $translator->setValue(null, $savedTranslator);
            } else {
                // Typed static: cannot be unset via reflection, so reset to null (nullable type).
                $translator->setValue(null, null);
            }
        }
    }
}
