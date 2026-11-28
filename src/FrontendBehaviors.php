<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Helper\File\Path;

/**
 * @brief       newsletter frontend behaviors.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class FrontendBehaviors
{
    /**
     * Add plugin CSS (subscription forms can be in widgets).
     */
    public static function publicHeadContent(): void
    {
        if (My::isActive()) {
            echo My::cssLoad('frontend');
        }
    }

    /**
     * Add plugin templates path.
     */
    public static function publicBeforeDocumentV2(): void
    {
        $theme  = App::blog()->settings()->get('system')->getStr('theme', false);
        $tplset = is_string($tplset = App::themes()->moduleInfo($theme, 'tplset')) ? $tplset : '';
        $root   = Path::real(My::path()) . DIRECTORY_SEPARATOR . 'default-templates' . DIRECTORY_SEPARATOR;

        App::frontend()->template()->setPath(
            App::frontend()->template()->getPath(),
            $root . ($tplset !== '' && is_dir($root . $tplset) ? $tplset : App::config()->defaultTplset())
        );
    }
}
