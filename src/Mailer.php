<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Dotclear\Helper\Html\Html;
use Dotclear\Helper\Network\Mail\Mail;
use Exception;

/**
 * @brief       newsletter mails.
 * @ingroup     newsletter
 *
 * Every mail has an HTML part and a text part (multipart/alternative).
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Mailer
{
    /**
     * Send a mail.
     *
     * @param   string              $to         The recipient address
     * @param   string              $subject    The subject
     * @param   string              $html       The complete HTML document
     * @param   array<int, string>  $headers    Additional headers
     *
     * @throws  Exception   If the mail can not be sent
     */
    public static function send(string $to, string $subject, string $html, array $headers = []): void
    {
        $eol      = trim((string) ini_get('sendmail_path')) !== '' ? "\n" : "\r\n";
        $boundary = 'nl-' . bin2hex(random_bytes(12));
        $from     = self::address(My::senderName(), My::senderEmail());

        $headers = array_merge([
            'From: ' . $from,
            'Reply-To: ' . My::senderEmail(),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: Dotclear newsletter',
        ], $headers);

        $body = 'This is a multi-part message in MIME format.' . $eol . $eol .
            '--' . $boundary . $eol .
            'Content-Type: text/plain; charset=UTF-8' . $eol .
            'Content-Transfer-Encoding: base64' . $eol . $eol .
            rtrim(chunk_split(base64_encode(Render::toText($html)), 76, $eol)) . $eol . $eol .
            '--' . $boundary . $eol .
            'Content-Type: text/html; charset=UTF-8' . $eol .
            'Content-Transfer-Encoding: base64' . $eol . $eol .
            rtrim(chunk_split(base64_encode($html), 76, $eol)) . $eol . $eol .
            '--' . $boundary . '--' . $eol;

        Mail::sendMail($to, Mail::B64Header($subject), $body, $headers);
    }

    /**
     * Send a letter to a subscriber.
     *
     * @param   MetaRecord  $letter         The letter
     * @param   MetaRecord  $subscriber     The subscriber
     */
    public static function sendLetter(MetaRecord $letter, MetaRecord $subscriber): void
    {
        $unsubscribe = Render::unsubscribeUrl($subscriber);
        $title       = $letter->strField('post_title');

        self::send(
            $subscriber->strField('email'),
            $title,
            Render::mailDocument($title, Render::letterContent($letter, $subscriber)),
            [
                // One click unsubscription (RFC 8058)
                'List-Unsubscribe: <' . $unsubscribe . '>',
                'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
                'List-Id: ' . self::listId(),
                'Precedence: bulk',
            ]
        );
    }

    /**
     * Send a test of a letter.
     *
     * Links to unsubscribe are not valid.
     *
     * @param   MetaRecord  $letter     The letter
     * @param   string      $email      The recipient address
     */
    public static function sendTest(MetaRecord $letter, string $email): void
    {
        $subscriber = MetaRecord::newFromArray([[
            'subscriber_id' => 0,
            'email'         => $email,
            'regcode'       => 'test',
            'state'         => My::STATE_ENABLED,
        ]]);
        $subscriber->fetch();

        $title = '[' . __('Test') . '] ' . $letter->strField('post_title');

        self::send($email, $title, Render::mailDocument($title, Render::letterContent($letter, $subscriber)));
    }

    /**
     * Send the mail to confirm a subscription.
     */
    public static function sendConfirm(MetaRecord $subscriber): void
    {
        $blog = App::blog()->name();
        $url  = Render::confirmUrl($subscriber);

        self::sendMessage(
            $subscriber->strField('email'),
            sprintf(__('Confirm your subscription to the newsletter of %s'), $blog),
            [
                sprintf(__('Someone, probably you, asked to subscribe this address to the newsletter of the blog %s.'), self::blogLink()),
                __('To confirm your subscription, please follow this link:'),
                '<a href="' . Html::escapeHTML($url) . '">' . Html::escapeHTML($url) . '</a>',
                __('If you did not ask for it, just ignore this message: you will not receive anything else.'),
            ]
        );
    }

    /**
     * Send the mail of a confirmed subscription.
     */
    public static function sendWelcome(MetaRecord $subscriber): void
    {
        $blog = App::blog()->name();
        $url  = Render::unsubscribeUrl($subscriber);

        self::sendMessage(
            $subscriber->strField('email'),
            sprintf(__('Your subscription to the newsletter of %s'), $blog),
            [
                sprintf(__('Your subscription to the newsletter of the blog %s is confirmed.'), self::blogLink()),
                __('You can unsubscribe at any time with the link at the bottom of each letter, or with this link:'),
                '<a href="' . Html::escapeHTML($url) . '">' . Html::escapeHTML($url) . '</a>',
            ]
        );
    }

    /**
     * Send the mail with the link to unsubscribe.
     */
    public static function sendUnsubscribe(MetaRecord $subscriber): void
    {
        $blog = App::blog()->name();
        $url  = Render::unsubscribeUrl($subscriber);

        self::sendMessage(
            $subscriber->strField('email'),
            sprintf(__('Unsubscribe from the newsletter of %s'), $blog),
            [
                sprintf(__('Someone, probably you, asked to unsubscribe this address from the newsletter of the blog %s.'), self::blogLink()),
                __('To unsubscribe, please follow this link:'),
                '<a href="' . Html::escapeHTML($url) . '">' . Html::escapeHTML($url) . '</a>',
                __('If you did not ask for it, just ignore this message: you will keep receiving the newsletter.'),
            ]
        );
    }

    /**
     * Send a short message made of paragraphs.
     *
     * @param   string              $to             The recipient address
     * @param   string              $subject        The subject
     * @param   array<int, string>  $paragraphs     The HTML paragraphs
     */
    private static function sendMessage(string $to, string $subject, array $paragraphs): void
    {
        $content = '';
        foreach ($paragraphs as $paragraph) {
            $content .= '<p>' . $paragraph . '</p>' . "\n";
        }

        self::send($to, $subject, Render::mailDocument($subject, $content));
    }

    /**
     * Get a link to the blog.
     */
    private static function blogLink(): string
    {
        return '<a href="' . Html::escapeHTML(App::blog()->url()) . '">' . Html::escapeHTML(App::blog()->name()) . '</a>';
    }

    /**
     * Get the identifier of the list of current blog.
     */
    private static function listId(): string
    {
        $host = parse_url(App::blog()->url(), PHP_URL_HOST);

        return self::encodeName(App::blog()->name()) . ' <newsletter.' . preg_replace('/[^a-z0-9_-]/i', '', App::blog()->id()) . '.' . (is_string($host) ? $host : 'localhost') . '>';
    }

    /**
     * Get an address header value.
     */
    private static function address(string $name, string $email): string
    {
        return $name === '' ? $email : self::encodeName($name) . ' <' . $email . '>';
    }

    /**
     * Encode a name for a mail header.
     */
    private static function encodeName(string $name): string
    {
        $name = trim(str_replace(["\r", "\n", '"'], '', $name));
        $b64  = Mail::B64Header($name);

        return $b64 !== $name ? $b64 : '"' . $name . '"';
    }
}
