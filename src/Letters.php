<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Dotclear\Database\Statement\SelectStatement;
use Dotclear\Helper\Date;

/**
 * @brief       newsletter letters.
 * @ingroup     newsletter
 *
 * Letters are entries of type "newsletter".
 * Linked entries and sending dates are metadata of the letter.
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Letters
{
    /**
     * Maximum number of entries proposed as recent entries.
     *
     * @var     int     RECENT_LIMIT
     */
    public const RECENT_LIMIT = 20;

    /**
     * Get letters of current blog.
     *
     * @param   array<string, mixed>    $params         The query parameters (see Blog::getPosts())
     * @param   bool                    $count_only     Only count letters
     */
    public static function getLetters(array $params = [], bool $count_only = false): MetaRecord
    {
        $params['post_type'] = My::POST_TYPE;

        return App::blog()->getPosts($params, $count_only);
    }

    /**
     * Get a letter of current blog.
     */
    public static function getLetter(int $id): MetaRecord
    {
        return $id > 0 ? self::getLetters(['post_id' => $id]) : MetaRecord::newFromArray([]);
    }

    /**
     * Get values of a metadata type of a letter.
     *
     * @return  array<int, string>
     */
    public static function getMeta(int $letter_id, string $type): array
    {
        $sql = new SelectStatement();
        $rs  = $sql
            ->column('meta_id')
            ->from(App::db()->con()->prefix() . App::meta()::META_TABLE_NAME)
            ->where('post_id = ' . $letter_id)
            ->and('meta_type = ' . $sql->quote($type))
            ->order('meta_id ASC')
            ->select();

        $res = [];
        while ($rs instanceof MetaRecord && $rs->fetch()) {
            $res[] = $rs->strField('meta_id');
        }

        return $res;
    }

    /**
     * Set the value of a metadata type of a letter.
     *
     * @param   string  $value  The value, an empty value deletes the metadata
     */
    public static function setMeta(int $letter_id, string $type, string $value): void
    {
        App::meta()->delPostMeta($letter_id, $type);
        if ($value !== '') {
            App::meta()->setPostMeta($letter_id, $type, $value);
        }
    }

    /**
     * Get ids of entries linked to a letter.
     *
     * @return  array<int, int>
     */
    public static function getPostsIds(int $letter_id): array
    {
        return array_values(array_unique(array_filter(array_map(intval(...), self::getMeta($letter_id, My::META_POST)))));
    }

    /**
     * Set entries linked to a letter.
     *
     * @param   array<int, int>     $ids    The entries ids
     */
    public static function setPostsIds(int $letter_id, array $ids): void
    {
        App::meta()->delPostMeta($letter_id, My::META_POST);
        foreach (array_unique(array_filter($ids)) as $id) {
            App::meta()->setPostMeta($letter_id, My::META_POST, (string) $id);
        }
    }

    /**
     * Get published entries linked to a letter, most recent first.
     */
    public static function getPosts(int $letter_id): MetaRecord
    {
        $ids = self::getPostsIds($letter_id);
        if ($ids === []) {
            return MetaRecord::newFromArray([]);
        }

        return App::blog()->getPosts([
            'post_id'     => $ids,
            'post_type'   => '',
            'post_status' => App::status()->post()::PUBLISHED,
            'sql'         => 'AND post_password IS NULL ',
            'order'       => 'post_dt DESC',
        ]);
    }

    /**
     * Get recent published entries, not linked to a letter already sent.
     *
     * Entries are published since the last sent letter (or the last month),
     * in the category set in the settings.
     */
    public static function getRecentPosts(): MetaRecord
    {
        // Date of last sent letter
        $sql = new SelectStatement();
        $rs  = $sql
            ->column($sql->max('meta_id'))
            ->from(App::db()->con()->prefix() . App::meta()::META_TABLE_NAME . ' M')
            ->join('INNER JOIN ' . App::db()->con()->prefix() . App::blog()::POST_TABLE_NAME . ' P ON P.post_id = M.post_id')
            ->where('P.blog_id = ' . $sql->quote(App::blog()->id()))
            ->and('M.meta_type = ' . $sql->quote(My::META_SENT))
            ->select();
        $last = $rs instanceof MetaRecord ? $rs->strField(0) : '';
        $time = $last !== '' ? (int) strtotime($last . ' UTC') : time() - 30 * 86400;

        $params = [
            'post_type'   => 'post',
            'post_status' => App::status()->post()::PUBLISHED,
            // Dates of entries are in the time zone of the blog
            'sql'         => 'AND post_password IS NULL AND post_dt > ' . $sql->quote(Date::str('%Y-%m-%d %H:%M:%S', $time, App::blog()->settings()->get('system')->getStr('blog_timezone'))) . ' ',
            'order'       => 'post_dt DESC',
            'limit'       => self::RECENT_LIMIT,
            'no_content'  => true,
        ];

        $cat_id = My::settings()->getInt('posts_category', false);
        if ($cat_id > 0) {
            $params['cat_id'] = $cat_id . ' ?sub';
        }

        return App::blog()->getPosts($params);
    }

    /**
     * Get start date (UTC) of the current sending of a letter.
     *
     * @return  string  The date, or an empty string if the letter is not being sent
     */
    public static function getSending(int $letter_id): string
    {
        return self::getMeta($letter_id, My::META_SENDING)[0] ?? '';
    }

    /**
     * Get end date (UTC) of the last sending of a letter.
     *
     * @return  string  The date, or an empty string if the letter has never been sent
     */
    public static function getSent(int $letter_id): string
    {
        $dates = self::getMeta($letter_id, My::META_SENT);

        return $dates === [] ? '' : (string) end($dates);
    }

    /**
     * Count subscribers waiting for the current sending of a letter.
     */
    public static function countWaiting(int $letter_id): int
    {
        $start = self::getSending($letter_id);

        return $start === '' ? 0 : Subscribers::getSubscribers([
            'state'       => My::STATE_ENABLED,
            'sent_before' => $start,
        ], true)->intField(0);
    }
}
