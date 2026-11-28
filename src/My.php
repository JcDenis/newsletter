<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Module\MyPlugin;

/**
 * @brief       newsletter My helper.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class My extends MyPlugin
{
    /**
     * Letters post type.
     *
     * @var     string  POST_TYPE
     */
    public const POST_TYPE = 'newsletter';

    /**
     * Subscribers database table name.
     *
     * @var     string  TABLE_NAME
     */
    public const TABLE_NAME = 'newsletter';

    /**
     * Permission to manage newsletters.
     *
     * @var     string  PERMISSION
     */
    public const PERMISSION = 'newsletter';

    /**
     * Meta type of a link between a letter and an entry.
     *
     * post_id is the letter, meta_id is the entry id.
     *
     * @var     string  META_POST
     */
    public const META_POST = 'newsletter_post';

    /**
     * Meta type of the start date (UTC) of the current sending of a letter.
     *
     * @var     string  META_SENDING
     */
    public const META_SENDING = 'newsletter_sending';

    /**
     * Meta type of the end date (UTC) of the last sending of a letter.
     *
     * @var     string  META_SENT
     */
    public const META_SENT = 'newsletter_sent';

    /**
     * Subscriber waiting for the confirmation of his address.
     *
     * @var     string  STATE_PENDING
     */
    public const STATE_PENDING = 'pending';

    /**
     * Subscriber receiving letters.
     *
     * @var     string  STATE_ENABLED
     */
    public const STATE_ENABLED = 'enabled';

    /**
     * Subscriber suspended by an administrator.
     *
     * @var     string  STATE_SUSPENDED
     */
    public const STATE_SUSPENDED = 'suspended';

    /**
     * Subscriber disabled (old unsubscriptions).
     *
     * @var     string  STATE_DISABLED
     */
    public const STATE_DISABLED = 'disabled';

    /**
     * Number of mails sent by request.
     *
     * @var     int     BATCH_SIZE
     */
    public const BATCH_SIZE = 20;

    /**
     * Minimum delay in seconds between two mails sent to an address from public forms.
     *
     * @var     int     REQUEST_DELAY
     */
    public const REQUEST_DELAY = 600;

    public static function checkCustomContext(int $context): ?bool
    {
        // Nothing runs on the data of version 3, except its uninstallation
        if (!in_array($context, [self::MODULE, self::INSTALL, self::UNINSTALL], true) && self::isOldVersion()) {
            return false;
        }

        return match ($context) {
            // Allow users with newsletter permission
            self::MANAGE, self::MENU => App::task()->checkContext('BACKEND')
                && App::blog()->isDefined()
                && self::canManage(),

            default => null,
        };
    }

    /**
     * Check if version 3 (or older) of the plugin is installed.
     *
     * Version 4 is a rewrite with another data model and no migration.
     */
    public static function isOldVersion(): bool
    {
        $version = App::version()->getVersion(self::id());

        return $version !== '' && version_compare($version, '4', '<');
    }

    /**
     * Get the message to uninstall version 3.
     */
    public static function oldVersionMessage(): string
    {
        return __('Version 3 of the plugin Newsletter is installed. Uninstall it with its data (plugin Uninstaller: table, settings and version of newsletter) before installing this version.');
    }

    /**
     * Check if current user can manage newsletters.
     *
     * Letters are entries: the user also needs the permission to write entries.
     */
    public static function canManage(): bool
    {
        if (App::auth()->check(App::auth()->makePermissions([
            App::auth()::PERMISSION_CONTENT_ADMIN,
        ]), App::blog()->id())) {
            return true;
        }

        return App::auth()->check(App::auth()->makePermissions([
            self::PERMISSION,
        ]), App::blog()->id()) && App::auth()->check(App::auth()->makePermissions([
            App::auth()::PERMISSION_USAGE,
        ]), App::blog()->id());
    }

    /**
     * Check if current user can send letters.
     *
     * Sent letters are published: the user also needs the permission to publish entries.
     */
    public static function canSend(): bool
    {
        return self::canManage() && App::auth()->check(App::auth()->makePermissions([
            App::auth()::PERMISSION_PUBLISH,
            App::auth()::PERMISSION_CONTENT_ADMIN,
        ]), App::blog()->id());
    }

    /**
     * Check if current user can change settings of newsletters.
     */
    public static function canConfigure(): bool
    {
        return App::auth()->check(App::auth()->makePermissions([
            App::auth()::PERMISSION_ADMIN,
        ]), App::blog()->id());
    }

    /**
     * Check if plugin is active on current blog.
     */
    public static function isActive(): bool
    {
        return App::blog()->isDefined() && self::settings()->getBool('active', false);
    }

    /**
     * Get sender name.
     */
    public static function senderName(): string
    {
        $name = trim(self::settings()->getStr('sender_name', false));

        return $name !== '' ? $name : App::blog()->name();
    }

    /**
     * Get sender email.
     */
    public static function senderEmail(): string
    {
        $email = trim(self::settings()->getStr('sender_email', false));

        return $email !== '' ? $email : App::config()->adminMailfrom();
    }

    /**
     * Get the content of entries shown in letters.
     *
     * @return  string  title, excerpt or content
     */
    public static function postsContent(): string
    {
        $value = self::settings()->getStr('posts_content', false);

        return in_array($value, ['title', 'excerpt', 'content'], true) ? $value : 'excerpt';
    }

    /**
     * Get subscribers states combo.
     *
     * @return  array<string, string>
     */
    public static function statesCombo(): array
    {
        return [
            __('Enabled')   => self::STATE_ENABLED,
            __('Pending')   => self::STATE_PENDING,
            __('Suspended') => self::STATE_SUSPENDED,
            __('Disabled')  => self::STATE_DISABLED,
        ];
    }

    /**
     * Get subscriber state name.
     */
    public static function stateName(string $state): string
    {
        $name = array_search($state, self::statesCombo(), true);

        return is_string($name) ? $name : __('Unknown');
    }

    /**
     * Get entries content combo.
     *
     * @return  array<string, string>
     */
    public static function postsContentCombo(): array
    {
        return [
            __('Title only')            => 'title',
            __('Excerpt (or content)') => 'excerpt',
            __('Excerpt and content')   => 'content',
        ];
    }
}
