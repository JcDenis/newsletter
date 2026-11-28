<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Helper\Process\TraitProcess;

/**
 * @brief       newsletter frontend class.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Frontend
{
    use TraitProcess;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::FRONTEND));
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        // Widgets are registered even if plugin is not active (they check it)
        App::behavior()->addBehavior('initWidgets', Widgets::init(...));

        // Template tags
        App::frontend()->template()->addValue('NewsletterMessage', FrontendTemplate::NewsletterMessage(...));
        App::frontend()->template()->addValue('NewsletterForm', FrontendTemplate::NewsletterForm(...));
        App::frontend()->template()->addValue('NewsletterURL', FrontendTemplate::NewsletterURL(...));
        App::frontend()->template()->addValue('NewslettersURL', FrontendTemplate::NewslettersURL(...));
        App::frontend()->template()->addValue('NewsletterLetterContent', FrontendTemplate::NewsletterLetterContent(...));

        App::behavior()->addBehaviors([
            'publicHeadContent'      => FrontendBehaviors::publicHeadContent(...),
            'publicBeforeDocumentV2' => FrontendBehaviors::publicBeforeDocumentV2(...),
        ]);

        return true;
    }
}
