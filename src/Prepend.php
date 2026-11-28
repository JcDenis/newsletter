<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Core\PostType;
use Dotclear\Helper\Process\TraitProcess;

/**
 * @brief       newsletter prepend class.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Prepend
{
    use TraitProcess;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::PREPEND));
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        // Public URLs (handlers check if plugin is active)
        App::url()->register('newsletter', 'newsletter', '^newsletter(?:/(.+))?$', FrontendUrl::subscription(...));
        App::url()->register('newsletter_letter', 'letter', '^letter/(.+)$', FrontendUrl::letter(...));
        App::url()->register('newsletter_preview', 'letterpreview', '^letterpreview/(.+)$', FrontendUrl::preview(...));
        App::url()->register('newsletters', 'newsletters', '^newsletters(?:/(.+))?$', FrontendUrl::letters(...));

        // Letters post type, backend URLs are set in Backend
        App::postTypes()->set(new PostType(
            My::POST_TYPE,
            '',
            App::url()->getURLFor('newsletter_letter', '%s'),
            'Newsletters'
        ));

        return true;
    }
}
