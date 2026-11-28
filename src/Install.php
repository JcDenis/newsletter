<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Dotclear\Database\Statement\DeleteStatement;
use Dotclear\Database\Statement\SelectStatement;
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

            // Upgrade from version 3.x
            self::growUp();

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

    /**
     * Upgrade settings and subscribers from version 3.x.
     */
    private static function growUp(): void
    {
        $old = App::version()->getVersion(My::id());
        if ($old === '' || version_compare($old, '4', '>=')) {
            return;
        }

        // Settings were serialized in a single setting
        $rs = App::blogs()->getBlogs();
        while ($rs->fetch()) {
            $settings = App::blogSettings()->createFromBlog($rs->strField('blog_id'))->get(My::id());

            if ($settings->settingExists('newsletter_flag')) {
                $settings->put('active', (bool) $settings->get('newsletter_flag'), BlogWorkspaceInterface::NS_BOOL);
            }

            $params = $settings->get('newsletter_parameters');
            $params = is_string($params) && $params !== '' ? @unserialize($params, ['allowed_classes' => false]) : [];
            if (is_array($params)) {
                $str = fn (string $key): string => isset($params[$key]) && is_string($params[$key]) ? trim($params[$key]) : '';
                $int = fn (string $key): int => isset($params[$key]) && is_numeric($params[$key]) ? (int) $params[$key] : 0;

                if ($str('editorName') !== '') {
                    $settings->put('sender_name', $str('editorName'), BlogWorkspaceInterface::NS_STRING);
                }
                if (filter_var($str('editorEmail'), FILTER_VALIDATE_EMAIL) !== false) {
                    $settings->put('sender_email', $str('editorEmail'), BlogWorkspaceInterface::NS_STRING);
                }
                if (!empty($params['autoConfirmSubscription'])) {
                    $settings->put('auto_confirm', true, BlogWorkspaceInterface::NS_BOOL);
                }
                if ($int('category') > 0) {
                    $settings->put('posts_category', $int('category'), BlogWorkspaceInterface::NS_INT);
                }
                if ($int('sizeContentPost') > 0) {
                    $settings->put('posts_length', $int('sizeContentPost'), BlogWorkspaceInterface::NS_INT);
                }
                if ($int('nbNewslettersPerPublicPage') > 0) {
                    $settings->put('public_limit', $int('nbNewslettersPerPublicPage'), BlogWorkspaceInterface::NS_INT);
                }
                if ($str('msgPresentationForm') !== '') {
                    $settings->put('form_text', strip_tags($str('msgPresentationForm')), BlogWorkspaceInterface::NS_STRING);
                }
                if (!empty($params['excerptRestriction'])) {
                    $settings->put('posts_content', 'excerpt', BlogWorkspaceInterface::NS_STRING);
                } elseif (array_key_exists('viewContentPost', $params)) {
                    $settings->put('posts_content', empty($params['viewContentPost']) ? 'title' : 'content', BlogWorkspaceInterface::NS_STRING);
                }
            }

            foreach (['newsletter_flag', 'newsletter_parameters', 'newsletter_errors', 'newsletter_messages'] as $id) {
                $settings->drop($id);
            }
        }

        // Links between entries and letters are now metadata of letters
        $table = App::db()->con()->prefix() . App::meta()::META_TABLE_NAME;
        $sql   = new SelectStatement();
        $rs    = $sql
            ->columns(['post_id', 'meta_id'])
            ->from($table)
            ->where('meta_type = ' . $sql->quote(My::META_POST_OLD))
            ->select();

        $links = [];
        while ($rs instanceof MetaRecord && $rs->fetch()) {
            if (is_numeric($rs->strField('meta_id'))) {
                $links[(int) $rs->strField('meta_id') . '-' . $rs->intField('post_id')] = [(int) $rs->strField('meta_id'), $rs->intField('post_id')];
            }
        }
        foreach ($links as [$letter_id, $post_id]) {
            $cur = App::db()->con()->openCursor($table);
            $cur->setIntField('post_id', $letter_id);
            $cur->setStrField('meta_type', My::META_POST);
            $cur->setStrField('meta_id', (string) $post_id);
            try {
                $cur->insert();
            } catch (Exception) {
                // letter deleted
            }
        }
        $del = new DeleteStatement();
        $del
            ->from($table)
            ->where('meta_type = ' . $del->quote(My::META_POST_OLD))
            ->delete();

        // Emails in lower case and new random tokens (old links used the address in clear)
        $sql = new SelectStatement();
        $rs  = $sql
            ->columns(['subscriber_id', 'email'])
            ->from(App::db()->con()->prefix() . My::TABLE_NAME)
            ->select();

        while ($rs instanceof MetaRecord && $rs->fetch()) {
            $cur = App::db()->con()->openCursor(App::db()->con()->prefix() . My::TABLE_NAME);
            $cur->setStrField('email', mb_strtolower(trim($rs->strField('email'))));
            $cur->setStrField('regcode', Subscribers::newToken());
            $cur->update('WHERE subscriber_id = ' . $rs->intField('subscriber_id'));
        }
    }
}
