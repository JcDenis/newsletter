<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use ArrayObject;
use Dotclear\App;
use Dotclear\Core\Backend\Favorites;
use Dotclear\Core\Backend\UserPrefFilter;
use Dotclear\Plugin\importExport\FlatBackupItem;
use Dotclear\Plugin\importExport\FlatExport;
use Dotclear\Plugin\importExport\FlatImportV2;
use Exception;

/**
 * @brief       newsletter backend behaviors.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class BackendBehaviors
{
    /**
     * Dashboard favorite.
     */
    public static function adminDashboardFavoritesV2(Favorites $favs): void
    {
        $favs->register(My::id(), [
            'title'       => My::name(),
            'url'         => My::manageUrl([], '&'),
            'small-icon'  => My::icons(),
            'large-icon'  => My::icons(),
            'permissions' => App::auth()->makePermissions([
                My::PERMISSION,
                App::auth()::PERMISSION_CONTENT_ADMIN,
            ]),
            'dashboard_cb' => function (ArrayObject $icon): void {
                $count = Subscribers::count(My::STATE_ENABLED);
                if ($count > 0) {
                    $icon['title'] = My::name() . '<br>' . sprintf(__('One subscriber', '%d subscribers', $count), $count);
                }
            },
        ]);
    }

    /**
     * Lists columns.
     *
     * @param   ArrayObject<string, mixed>  $cols   The columns
     */
    public static function adminColumnsListsV2(ArrayObject $cols): void
    {
        $cols[My::id()] = [
            __('Letters'),
            [
                'entries' => [true, __('Entries')],
                'sent'    => [true, __('Sent')],
                'date'    => [true, __('Date')],
                'author'  => [true, __('Author')],
            ],
        ];
        $cols[My::id() . '_subscribers'] = [
            __('Subscribers'),
            [
                'state'      => [true, __('State')],
                'subscribed' => [true, __('Subscription')],
                'lastsent'   => [true, __('Last letter')],
            ],
        ];
    }

    /**
     * Lists sort options.
     *
     * @param   ArrayObject<array-key, UserPrefFilter>  $filters  The lists filters
     */
    public static function adminFiltersListsV3(ArrayObject $filters): void
    {
        $filters->append(new UserPrefFilter(
            My::id(),
            __('Letters'),
            [
                __('Date')   => 'post_dt',
                __('Title')  => 'post_title',
                __('Author') => 'user_id',
                __('Status') => 'post_status',
            ],
            'post_dt',
            'desc',
            __('letters per page'),
            30
        ));
        $filters->append(new UserPrefFilter(
            My::id() . '_subscribers',
            __('Subscribers'),
            [
                __('Subscription') => 'subscribed',
                __('Email')        => 'email',
                __('State')        => 'state',
                __('Last letter')  => 'lastsent',
            ],
            'subscribed',
            'desc',
            __('subscribers per page'),
            30
        ));
    }

    /**
     * Export subscribers of all blogs.
     */
    public static function exportFullV2(FlatExport $exp): void
    {
        $exp->exportTable(My::TABLE_NAME);
    }

    /**
     * Export subscribers of a blog.
     */
    public static function exportSingleV2(FlatExport $exp, string $blog_id): void
    {
        $exp->export(
            My::TABLE_NAME,
            'SELECT subscriber_id, blog_id, email, regcode, state, subscribed, lastsent ' .
            'FROM ' . App::db()->con()->prefix() . My::TABLE_NAME . ' ' .
            "WHERE blog_id = '" . App::db()->con()->escapeStr($blog_id) . "'"
        );
    }

    /**
     * Prepare import of subscribers.
     */
    public static function importInitV2(FlatImportV2 $bk): void
    {
        $bk->setExtraCursor(My::TABLE_NAME, Subscribers::openCursor());
    }

    /**
     * Import subscribers of all blogs.
     */
    public static function importFullV2(FlatBackupItem $line, FlatImportV2 $bk): void
    {
        $cur = $bk->getExtraCursor(My::TABLE_NAME);
        if ($line->__name !== My::TABLE_NAME || $cur === null) {
            return;
        }

        $cur->clean();
        $cur->setIntField('subscriber_id', (int) $line->f('subscriber_id'));
        $cur->setStrField('blog_id', $line->f('blog_id'));
        $cur->setStrField('email', $line->f('email'));
        $cur->setStrField('regcode', $line->f('regcode') !== '' ? $line->f('regcode') : Subscribers::newToken());
        $cur->setStrField('state', $line->f('state'));
        $cur->setStrField('subscribed', $line->f('subscribed'));
        if ($line->exists('lastsent') && $line->f('lastsent') !== '') {
            $cur->setStrField('lastsent', $line->f('lastsent'));
        }
        $cur->insert();
    }

    /**
     * Import subscribers of a blog into current blog.
     */
    public static function importSingleV2(FlatBackupItem $line, FlatImportV2 $bk): void
    {
        if ($line->__name !== My::TABLE_NAME) {
            return;
        }

        $email = Subscribers::cleanEmail($line->f('email'));
        $state = $line->f('state');
        if ($email === '' || !Subscribers::getByEmail($email)->isEmpty()) {
            return;
        }

        try {
            Subscribers::add($email, in_array($state, My::statesCombo(), true) ? $state : My::STATE_PENDING);
        } catch (Exception) {
            // ignore invalid line
        }
    }
}
