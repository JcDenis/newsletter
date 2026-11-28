<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Database\Cursor;
use Dotclear\Database\MetaRecord;
use Dotclear\Database\Statement\DeleteStatement;
use Dotclear\Database\Statement\SelectStatement;
use Exception;

/**
 * @brief       newsletter subscribers.
 * @ingroup     newsletter
 *
 * Subscribers are stored in table "newsletter", one line per blog and address.
 * The token (field regcode) authenticates the links sent to the subscriber.
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Subscribers
{
    /**
     * Columns allowed to sort subscribers.
     *
     * @var     array<int, string>  SORT_COLUMNS
     */
    public const SORT_COLUMNS = ['email', 'state', 'subscribed', 'lastsent'];

    /**
     * Get a new random token.
     */
    public static function newToken(): string
    {
        return bin2hex(random_bytes(20));
    }

    /**
     * Normalize an email address.
     *
     * @return  string  The address in lower case, or an empty string if it is not valid
     */
    public static function cleanEmail(string $email): string
    {
        $email = mb_strtolower(trim($email));

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : '';
    }

    /**
     * Get subscribers of current blog.
     *
     * Parameters:
     * - subscriber_id: int or array of int
     * - email: exact address
     * - state: string or array of string
     * - q: part of address
     * - sent_before: UTC datetime, subscribers who have not received a letter since this date
     * - order: column and direction (see SORT_COLUMNS)
     * - limit: int or array [offset, number]
     *
     * @param   array<string, mixed>    $params         The query parameters
     * @param   bool                    $count_only     Only count subscribers
     */
    public static function getSubscribers(array $params = [], bool $count_only = false): MetaRecord
    {
        $sql = new SelectStatement();
        $sql
            ->from(App::db()->con()->prefix() . My::TABLE_NAME)
            ->where('blog_id = ' . $sql->quote(App::blog()->id()));

        if ($count_only) {
            $sql->column($sql->count('subscriber_id'));
        } else {
            $sql->columns(['subscriber_id', 'blog_id', 'email', 'regcode', 'state', 'subscribed', 'lastsent', 'requestdt']);
        }

        if (isset($params['subscriber_id'])) {
            $ids = is_array($params['subscriber_id']) ? $params['subscriber_id'] : [$params['subscriber_id']];
            $ids = array_values(array_filter(array_map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $ids)));
            $sql->and($ids === [] ? '1 = 0' : 'subscriber_id' . $sql->in($ids, 'int'));
        }

        if (isset($params['email']) && is_string($params['email'])) {
            $sql->and('email = ' . $sql->quote(mb_strtolower(trim($params['email']))));
        }

        if (isset($params['state']) && $params['state'] !== '') {
            $states = is_array($params['state']) ? $params['state'] : [$params['state']];
            $states = array_values(array_filter($states, fn (mixed $s): bool => is_string($s) && in_array($s, My::statesCombo(), true)));
            $sql->and($states === [] ? '1 = 0' : 'state' . $sql->in($states));
        }

        if (isset($params['q']) && is_string($params['q']) && trim($params['q']) !== '') {
            // Addresses are stored in lower case
            $sql->and($sql->like('email', '%' . mb_strtolower(trim($params['q'])) . '%'));
        }

        if (isset($params['sent_before']) && is_string($params['sent_before'])) {
            $sql->and($sql->orGroup([
                $sql->isNull('lastsent'),
                'lastsent < ' . $sql->quote($params['sent_before']),
            ]));
        }

        if (!$count_only) {
            $order = isset($params['order']) && is_string($params['order']) ? explode(' ', trim($params['order'])) : [];
            $sort  = in_array($order[0] ?? '', self::SORT_COLUMNS, true) ? $order[0] : 'subscribed';
            $dir   = strtolower($order[1] ?? '') === 'asc' ? 'ASC' : 'DESC';
            $sql->order([$sort . ' ' . $dir, 'subscriber_id ' . $dir]);

            $limit = $params['limit'] ?? null;
            if (is_int($limit) && $limit > 0) {
                $sql->limit($limit);
            } elseif (is_array($limit) && is_numeric($limit[0] ?? null) && is_numeric($limit[1] ?? null)) {
                $sql->limit([(int) $limit[0], (int) $limit[1]]);
            }
        }

        $rs = $sql->select();

        return $rs instanceof MetaRecord ? $rs : MetaRecord::newFromArray([]);
    }

    /**
     * Count subscribers of current blog.
     *
     * @param   string  $state  The state, all states if empty
     */
    public static function count(string $state = ''): int
    {
        return self::getSubscribers($state === '' ? [] : ['state' => $state], true)->intField(0);
    }

    /**
     * Get a subscriber of current blog.
     */
    public static function get(int $id): MetaRecord
    {
        return self::getSubscribers(['subscriber_id' => $id]);
    }

    /**
     * Get a subscriber of current blog by address.
     */
    public static function getByEmail(string $email): MetaRecord
    {
        return self::getSubscribers(['email' => $email]);
    }

    /**
     * Get a subscriber of current blog by id and token.
     *
     * @return  null|MetaRecord     The subscriber, or null if the token does not match
     */
    public static function getByToken(int $id, string $token): ?MetaRecord
    {
        $rs = self::get($id);
        if ($rs->isEmpty() || $token === '' || !hash_equals($rs->strField('regcode'), $token)) {
            return null;
        }

        return $rs;
    }

    /**
     * Open a cursor on subscribers table.
     */
    public static function openCursor(): Cursor
    {
        return App::db()->con()->openCursor(App::db()->con()->prefix() . My::TABLE_NAME);
    }

    /**
     * Add a subscriber to current blog.
     *
     * @return  int     The new subscriber id
     */
    public static function add(string $email, string $state = My::STATE_PENDING): int
    {
        $email = self::cleanEmail($email);
        if ($email === '') {
            throw new Exception(__('Invalid email address.'));
        }
        if (!self::getByEmail($email)->isEmpty()) {
            throw new Exception(sprintf(__('Address %s is already subscribed.'), $email));
        }
        if (!in_array($state, My::statesCombo(), true)) {
            $state = My::STATE_PENDING;
        }

        // Ids are unique for all blogs (no table lock: it breaks imports and foreign keys checks with MySQL)
        $sql = new SelectStatement();
        $rs  = $sql
            ->column($sql->max('subscriber_id'))
            ->from(App::db()->con()->prefix() . My::TABLE_NAME)
            ->select();
        $id = ($rs instanceof MetaRecord ? $rs->intField(0) : 0) + 1;

        $cur = self::openCursor();
        $cur->setIntField('subscriber_id', $id);
        $cur->setStrField('blog_id', App::blog()->id());
        $cur->setStrField('email', $email);
        $cur->setStrField('regcode', self::newToken());
        $cur->setStrField('state', $state);
        $cur->setStrField('subscribed', gmdate('Y-m-d H:i:s'));
        $cur->insert();

        return $id;
    }

    /**
     * Update subscribers of current blog.
     *
     * @param   array<int, int>     $ids    The subscribers ids
     */
    public static function update(array $ids, Cursor $cur): void
    {
        $ids = array_values(array_filter($ids));
        if ($ids === []) {
            return;
        }

        $sql = new SelectStatement();
        $cur->update(
            'WHERE blog_id = ' . $sql->quote(App::blog()->id()) . ' ' .
            'AND subscriber_id' . $sql->in($ids, 'int')
        );
    }

    /**
     * Change state of subscribers.
     *
     * @param   array<int, int>     $ids    The subscribers ids
     */
    public static function setState(array $ids, string $state): void
    {
        if (!in_array($state, My::statesCombo(), true)) {
            throw new Exception(__('Unknown state'));
        }

        $cur = self::openCursor();
        $cur->setStrField('state', $state);
        self::update($ids, $cur);
    }

    /**
     * Set date (UTC) of last letter sent to a subscriber.
     */
    public static function setLastSent(int $id): void
    {
        $cur = self::openCursor();
        $cur->setStrField('lastsent', gmdate('Y-m-d H:i:s'));
        self::update([$id], $cur);
    }

    /**
     * Set date (UTC) of last mail sent to a subscriber from public forms.
     */
    public static function setRequested(int $id): void
    {
        $cur = self::openCursor();
        $cur->setStrField('requestdt', gmdate('Y-m-d H:i:s'));
        self::update([$id], $cur);
    }

    /**
     * Check if a mail can be sent to a subscriber from public forms.
     */
    public static function canRequest(MetaRecord $rs): bool
    {
        $last = $rs->strField('requestdt');

        return $last === '' || (int) strtotime($last . ' UTC') < time() - My::REQUEST_DELAY;
    }

    /**
     * Delete subscribers of current blog.
     *
     * @param   array<int, int>     $ids    The subscribers ids
     */
    public static function delete(array $ids): void
    {
        $ids = array_values(array_filter($ids));
        if ($ids === []) {
            return;
        }

        $sql = new DeleteStatement();
        $sql
            ->from(App::db()->con()->prefix() . My::TABLE_NAME)
            ->where('blog_id = ' . $sql->quote(App::blog()->id()))
            ->and('subscriber_id' . $sql->in($ids, 'int'))
            ->delete();
    }

    /**
     * Get subscribers of current blog as CSV (address;state;subscription date).
     *
     * @param   array<string, mixed>    $params     The query parameters
     */
    public static function toCsv(array $params = []): string
    {
        unset($params['limit']);
        $params['order'] = 'email asc';

        $res = 'email;state;subscribed' . "\n";
        $rs  = self::getSubscribers($params);
        while ($rs->fetch()) {
            $res .= $rs->strField('email') . ';' . $rs->strField('state') . ';' . $rs->strField('subscribed') . "\n";
        }

        return $res;
    }
}
