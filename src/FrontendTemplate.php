<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use ArrayObject;
use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Dotclear\Helper\Html\Html;

/**
 * @brief       newsletter template tags.
 * @ingroup     newsletter
 *
 * Template tags return PHP code compiled in templates cache,
 * which calls the static methods of this class.
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class FrontendTemplate
{
    /**
     * tpl:NewsletterMessage: message of the subscription page.
     *
     * @param   ArrayObject<string, mixed>  $attr   The attributes
     */
    public static function NewsletterMessage(ArrayObject $attr): string
    {
        return '<?= ' . self::class . '::message() ?>';
    }

    /**
     * tpl:NewsletterForm: subscription form (or unsubscription confirmation).
     *
     * @param   ArrayObject<string, mixed>  $attr   The attributes
     */
    public static function NewsletterForm(ArrayObject $attr): string
    {
        return '<?= ' . self::class . '::page() ?>';
    }

    /**
     * tpl:NewsletterURL: URL of the subscription page.
     *
     * @param   ArrayObject<string, mixed>  $attr   The attributes
     */
    public static function NewsletterURL(ArrayObject $attr): string
    {
        return '<?= ' . sprintf(App::frontend()->template()->getFilters($attr), Render::class . '::subscriptionUrl()') . ' ?>';
    }

    /**
     * tpl:NewslettersURL: URL of the letters archive.
     *
     * @param   ArrayObject<string, mixed>  $attr   The attributes
     */
    public static function NewslettersURL(ArrayObject $attr): string
    {
        return '<?= ' . sprintf(App::frontend()->template()->getFilters($attr), self::class . '::lettersUrl()') . ' ?>';
    }

    /**
     * tpl:NewsletterLetterContent: content of current letter, with entries.
     *
     * @param   ArrayObject<string, mixed>  $attr   The attributes
     */
    public static function NewsletterLetterContent(ArrayObject $attr): string
    {
        return '<?= ' . self::class . '::letterContent() ?>';
    }

    /**
     * Get URL of the letters archive.
     */
    public static function lettersUrl(): string
    {
        return App::blog()->url() . App::url()->getURLFor('newsletters');
    }

    /**
     * Get message of the subscription page.
     */
    public static function message(): string
    {
        if (FrontendUrl::$message === '') {
            return '';
        }

        return '<p class="newsletter-message' . (FrontendUrl::$error ? ' error' : ' success') . '" role="status">' .
            Html::escapeHTML(FrontendUrl::$message) .
            '</p>';
    }

    /**
     * Get form of the subscription page.
     */
    public static function page(): string
    {
        if (FrontendUrl::$unsubscribe !== '') {
            return '<form action="' . Html::escapeHTML(FrontendUrl::$unsubscribe) . '" method="post" class="newsletter-form">' .
                '<p><input type="submit" value="' . Html::escapeHTML(__('Unsubscribe')) . '"></p>' .
                '</form>';
        }

        return FrontendUrl::$form ? self::form('newsletter-page', FrontendUrl::$email) : '';
    }

    /**
     * Get a subscription form.
     *
     * @param   string  $id     The form id (prefix of fields ids)
     * @param   string  $email  The address typed
     */
    public static function form(string $id, string $email = ''): string
    {
        $text = trim(My::settings()->getStr('form_text', false));
        $id   = Html::escapeHTML($id);

        return '<form action="' . Html::escapeHTML(Render::subscriptionUrl()) . '" method="post" class="newsletter-form" id="' . $id . '">' .
            ($text !== '' ? '<p class="newsletter-text">' . nl2br(Html::escapeHTML($text)) . '</p>' : '') .
            '<p class="newsletter-email"><label for="' . $id . '-email">' . __('Email address:') . '</label> ' .
            '<input type="email" name="nl_email" id="' . $id . '-email" value="' . Html::escapeHTML($email) . '" maxlength="255" required autocomplete="email"></p>' .
            // Honeypot field, hidden by CSS
            '<p class="newsletter-website" aria-hidden="true"><label for="' . $id . '-website">' . __('Leave this field empty:') . '</label> ' .
            '<input type="text" name="nl_website" id="' . $id . '-website" value="" tabindex="-1" autocomplete="off"></p>' .
            '<p class="newsletter-action">' .
            '<label class="classic"><input type="radio" name="nl_action" value="subscribe" checked> ' . __('Subscribe') . '</label> ' .
            '<label class="classic"><input type="radio" name="nl_action" value="unsubscribe"> ' . __('Unsubscribe') . '</label>' .
            '</p>' .
            '<p class="newsletter-submit"><input type="submit" value="' . Html::escapeHTML(__('Send')) . '"></p>' .
            '</form>';
    }

    /**
     * Get content of current letter.
     */
    public static function letterContent(): string
    {
        $letter = App::frontend()->context()->__get('posts');

        return $letter instanceof MetaRecord && !$letter->isEmpty() ? Render::letterContent($letter) : '';
    }
}
