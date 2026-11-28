<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\Helper\Process\TraitProcess;
use Dotclear\Plugin\Uninstaller\Uninstaller;

/**
 * @brief       newsletter uninstall class.
 * @ingroup     newsletter
 *
 * Letters are entries: they are not deleted.
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Uninstall
{
    use TraitProcess;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::UNINSTALL));
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        Uninstaller::instance()
            ->addUserAction('tables', 'delete', My::TABLE_NAME)
            ->addUserAction('settings', 'delete_all', My::id())
            ->addUserAction('plugins', 'delete', My::id())
            ->addUserAction('versions', 'delete', My::id())
            ->addDirectAction('tables', 'delete', My::TABLE_NAME)
            ->addDirectAction('settings', 'delete_all', My::id())
            ->addDirectAction('plugins', 'delete', My::id())
            ->addDirectAction('versions', 'delete', My::id())
        ;

        // no custom action
        return false;
    }
}
