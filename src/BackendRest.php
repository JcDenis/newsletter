<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Exception;

/**
 * @brief       newsletter backend REST service.
 * @ingroup     newsletter
 *
 * A letter is sent by small batches, called one after the other by the admin page.
 * A sending can be stopped and resumed: subscribers who have received the letter
 * since the start of the sending are skipped.
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class BackendRest
{
    /**
     * Start, continue or stop the sending of a letter.
     *
     * POST parameters: id (letter), step (start, next or stop).
     * Errors are returned in the payload (REST errors are hidden outside debug mode).
     *
     * @param   array<string, mixed>   $get    cleaned $_GET
     * @param   array<string, mixed>   $post   cleaned $_POST
     *
     * @return  array<string, mixed>
     */
    public static function send(array $get, array $post): array
    {
        $res = [
            'sent'      => 0,
            'remaining' => 0,
            'done'      => false,
            'error'     => '',
        ];

        try {
            if (!My::canSend()) {
                throw new Exception(__('You are not allowed to send letters.'));
            }
            if (!My::isActive()) {
                throw new Exception(__('Newsletters are disabled on this blog.'));
            }

            $id     = is_numeric($post['id'] ?? null) ? (int) $post['id'] : 0;
            $step   = is_string($post['step'] ?? null) ? $post['step'] : '';
            $letter = Letters::getLetter($id);
            if ($letter->isEmpty()) {
                throw new Exception(__('This letter does not exist.'));
            }

            if ($step === 'stop') {
                Letters::setMeta($id, My::META_SENDING, '');
                $res['done'] = true;

                return $res;
            }

            if ($step === 'start') {
                // Letters are published when they are sent, to be readable on the blog
                if ($letter->intField('post_status') !== App::status()->post()::PUBLISHED) {
                    App::blog()->updPostStatus($id, App::status()->post()::PUBLISHED);
                    $letter = Letters::getLetter($id);
                }
                if (Letters::getSending($id) === '') {
                    Letters::setMeta($id, My::META_SENDING, gmdate('Y-m-d H:i:s'));
                }
            }

            $start = Letters::getSending($id);
            if ($start === '') {
                throw new Exception(__('This letter is not being sent.'));
            }

            if ($step === 'next') {
                $rs = Subscribers::getSubscribers([
                    'state'       => My::STATE_ENABLED,
                    'sent_before' => $start,
                    'order'       => 'subscribed asc',
                    'limit'       => My::BATCH_SIZE,
                ]);
                while ($rs->fetch()) {
                    // A failure is usually global (mail server): stop here, the sending can be resumed
                    Mailer::sendLetter($letter, $rs);
                    Subscribers::setLastSent($rs->intField('subscriber_id'));
                    $res['sent']++;
                }
            }

            $res['remaining'] = Letters::countWaiting($id);
            if ($res['remaining'] === 0) {
                Letters::setMeta($id, My::META_SENDING, '');
                Letters::setMeta($id, My::META_SENT, gmdate('Y-m-d H:i:s'));
                $res['done'] = true;
            }
        } catch (Exception $e) {
            $res['error'] = $e->getMessage();
        }

        return $res;
    }
}
