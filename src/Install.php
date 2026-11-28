<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Helper\Process\TraitProcess;
use Dotclear\Interface\Core\BlogWorkspaceInterface;
use Exception;

/**
 * @brief       newsletter install class.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Install
{
    use TraitProcess;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::INSTALL));
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        // Version 3 has another data model: it must be uninstalled first.
        // The exception goes to the core, which shows it and keeps the old version.
        if (My::isOldVersion()) {
            throw new Exception(My::oldVersionMessage());
        }

        try {
            $s = App::db()->structure();
            $s->table(My::TABLE_NAME)
                ->field('subscriber_id', 'integer', 0, false)
                ->field('blog_id', 'varchar', 32, false)
                ->field('email', 'varchar', 255, false)
                ->field('regcode', 'varchar', 255, false)
                ->field('state', 'varchar', 255, false)
                ->field('subscribed', 'timestamp', 0, false, 'now()')
                ->field('lastsent', 'timestamp', 0, true)
                ->field('requestdt', 'timestamp', 0, true)

                ->primary('pk_newsletter', 'blog_id', 'subscriber_id')
                ->unique('uk_newsletter', 'subscriber_id')
                ->index('idx_newsletter_blog_id', 'btree', 'blog_id')
                ->index('idx_newsletter_email', 'btree', 'email')
                ->index('idx_newsletter_lastsent', 'btree', 'lastsent')
                ->reference('fk_newsletter_blog', 'blog_id', 'blog', 'blog_id', 'cascade', 'cascade');

            try {
                App::db()->structure()->synchronize($s);
            } catch (Exception $e) {
                // SQLite can not change existing fields,
                // this is not an issue if all fields exist.
                $fields = App::db()->con()->schema()->getColumns(App::db()->con()->prefix() . My::TABLE_NAME);
                foreach (['subscriber_id', 'email', 'regcode', 'state', 'lastsent', 'requestdt'] as $field) {
                    if (!isset($fields[$field])) {
                        throw $e;
                    }
                }
            }

            // Default settings
            $s = My::settings();
            $s->put('active', false, BlogWorkspaceInterface::NS_BOOL, 'Enable newsletters', false, true);
            $s->put('sender_name', '', BlogWorkspaceInterface::NS_STRING, 'Sender name', false, true);
            $s->put('sender_email', '', BlogWorkspaceInterface::NS_STRING, 'Sender email', false, true);
            $s->put('auto_confirm', false, BlogWorkspaceInterface::NS_BOOL, 'Subscriptions without confirmation', false, true);
            $s->put('posts_content', 'excerpt', BlogWorkspaceInterface::NS_STRING, 'Content of entries in letters', false, true);
            $s->put('posts_length', 300, BlogWorkspaceInterface::NS_INT, 'Maximum length of entries content', false, true);
            $s->put('posts_category', 0, BlogWorkspaceInterface::NS_INT, 'Category of recent entries', false, true);
            $s->put('letter_css', '', BlogWorkspaceInterface::NS_STRING, 'Style of letters', false, true);
            $s->put('form_text', '', BlogWorkspaceInterface::NS_STRING, 'Text of subscription form', false, true);
            $s->put('public_limit', 10, BlogWorkspaceInterface::NS_INT, 'Number of letters per public page', false, true);

            return true;
        } catch (Exception $e) {
            App::error()->add($e->getMessage());
        }

        return true;
    }
}
