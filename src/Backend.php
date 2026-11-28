<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Core\Backend\Menus;
use Dotclear\Core\PostType;
use Dotclear\Helper\Process\TraitProcess;

/**
 * @brief       newsletter backend class.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Backend
{
    use TraitProcess;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::BACKEND));
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        // Permission to manage newsletters
        App::auth()->setPermissionType(My::PERMISSION, __('manage newsletters'));

        // Letters post type with backend URLs
        $icons = My::icons();
        App::postTypes()->set(new PostType(
            My::POST_TYPE,
            urldecode(My::manageUrl(['part' => 'letter', 'id' => '%d'], '&')),
            App::url()->getURLFor('newsletter_letter', '%s'),
            'Newsletters',
            urldecode(My::manageUrl([], '&')),
            $icons[0] ?? '',
            $icons[1] ?? $icons[0] ?? ''
        ));

        // backend sidebar menu icon
        My::addBackendMenuItem(Menus::MENU_BLOG);

        App::behavior()->addBehaviors([
            'initWidgets'               => Widgets::init(...),
            'adminDashboardFavoritesV2' => BackendBehaviors::adminDashboardFavoritesV2(...),
            'adminColumnsListsV2'       => BackendBehaviors::adminColumnsListsV2(...),
            'adminFiltersListsV3'       => BackendBehaviors::adminFiltersListsV3(...),
            'exportFullV2'              => BackendBehaviors::exportFullV2(...),
            'exportSingleV2'            => BackendBehaviors::exportSingleV2(...),
            'importInitV2'              => BackendBehaviors::importInitV2(...),
            'importFullV2'              => BackendBehaviors::importFullV2(...),
            'importSingleV2'            => BackendBehaviors::importSingleV2(...),
        ]);

        // Sending of letters by small batches
        App::rest()->addFunction('newsletterSend', BackendRest::send(...));

        return true;
    }
}
