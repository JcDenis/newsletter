<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Dotclear\Helper\Html\Html;
use Dotclear\Helper\Text;
use Dotclear\Schema\Extension\Post;

/**
 * @brief       newsletter letters rendering.
 * @ingroup     newsletter
 *
 * Keywords of letters content (kept from version 3):
 * - LISTPOSTS: entries linked to the letter
 * - LINK_VISU_ONLINE: link to the letter on the blog
 * - USER_DELETE: link to unsubscribe
 * - USER_SUSPEND: removed, replaced by nothing
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Render
{
    /**
     * Keywords of letters content.
     *
     * @var     array<int, string>  KEYWORDS
     */
    public const KEYWORDS = ['LISTPOSTS', 'LINK_VISU_ONLINE', 'USER_DELETE', 'USER_SUSPEND'];

    /**
     * Get the default content of a new letter.
     *
     * @param   string  $format     The text format
     */
    public static function defaultContent(string $format): string
    {
        return $format === 'xhtml' ?
            "<p>LINK_VISU_ONLINE</p>\n<p>LISTPOSTS</p>\n<p>USER_DELETE</p>" :
            "LINK_VISU_ONLINE\n\nLISTPOSTS\n\nUSER_DELETE";
    }

    /**
     * Get public URL of a letter.
     */
    public static function letterUrl(MetaRecord $letter): string
    {
        return Post::getURL($letter);
    }

    /**
     * Get public URL of the subscription page.
     *
     * @param   string  $args   The arguments (command, id, token)
     */
    public static function subscriptionUrl(string $args = ''): string
    {
        return App::blog()->url() . App::url()->getURLFor('newsletter', $args);
    }

    /**
     * Get public URL to unsubscribe.
     */
    public static function unsubscribeUrl(MetaRecord $subscriber): string
    {
        return self::subscriptionUrl('unsubscribe/' . $subscriber->intField('subscriber_id') . '/' . $subscriber->strField('regcode'));
    }

    /**
     * Get public URL to confirm a subscription.
     */
    public static function confirmUrl(MetaRecord $subscriber): string
    {
        return self::subscriptionUrl('confirm/' . $subscriber->intField('subscriber_id') . '/' . $subscriber->strField('regcode'));
    }

    /**
     * Get the content of a letter with its keywords replaced.
     *
     * @param   MetaRecord          $letter         The letter
     * @param   null|MetaRecord     $subscriber     The subscriber (null for the online version)
     */
    public static function letterContent(MetaRecord $letter, ?MetaRecord $subscriber = null): string
    {
        $content = Html::absoluteURLs($letter->strField('post_content_xhtml'), self::letterUrl($letter));

        $online = $subscriber instanceof MetaRecord ?
            '<p class="letter-visu"><a href="' . Html::escapeHTML(self::letterUrl($letter)) . '">' . __('Read this letter on the blog') . '</a></p>' :
            '';
        $unsubscribe = $subscriber instanceof MetaRecord ?
            '<p class="letter-unsubscribe"><a href="' . Html::escapeHTML(self::unsubscribeUrl($subscriber)) . '">' . __('Unsubscribe from this newsletter') . '</a></p>' :
            '';

        $replacements = [
            'LISTPOSTS'        => self::posts($letter->intField('post_id')),
            'LINK_VISU_ONLINE' => $online,
            'USER_DELETE'      => $unsubscribe,
            'USER_SUSPEND'     => '',
        ];

        // Mails always have a link to unsubscribe
        $has_unsubscribe = str_contains($content, 'USER_DELETE');

        foreach ($replacements as $keyword => $replacement) {
            // Keyword alone in a paragraph (block replacement), then anywhere else
            $content = (string) preg_replace('#<p>\s*' . $keyword . '\s*</p>#', $replacement, $content);
            $content = str_replace($keyword, $replacement, $content);
        }

        if (!$has_unsubscribe) {
            $content .= $unsubscribe;
        }

        return $content;
    }

    /**
     * Get the entries block of a letter.
     */
    public static function posts(int $letter_id): string
    {
        $rs = Letters::getPosts($letter_id);
        if ($rs->isEmpty()) {
            return '';
        }

        $mode   = My::postsContent();
        $length = My::settings()->getInt('posts_length', false);
        $res    = '';

        while ($rs->fetch()) {
            $url  = Post::getURL($rs);
            $item = '<div class="letter-post">' .
                '<h3 class="post-title"><a href="' . Html::escapeHTML($url) . '">' . Html::escapeHTML($rs->strField('post_title')) . '</a></h3>' .
                '<p class="post-info">' . sprintf(
                    __('Published on %s by %s'),
                    Html::escapeHTML(Post::getDate($rs, App::blog()->settings()->get('system')->getStr('date_format'))),
                    Html::escapeHTML(Post::getAuthorCN($rs))
                ) . '</p>';

            if ($mode !== 'title') {
                $excerpt = Post::getExcerpt($rs, true);
                $content = $mode === 'content' || trim($excerpt) === '' ?
                    trim($excerpt . ' ' . Post::getContent($rs, true)) :
                    $excerpt;

                if ($length > 0) {
                    $text = trim((string) preg_replace('/\s+/u', ' ', Html::decodeEntities(Html::clean($content))));
                    $cut  = Text::cutString($text, $length);
                    $item .= '<div class="post-content"><p>' . Html::escapeHTML($cut) . ($cut !== $text ? '&nbsp;&hellip;' : '') . '</p></div>';
                } elseif ($content !== '') {
                    $item .= '<div class="post-content">' . $content . '</div>';
                }
            }

            $item .= '<p class="read-it"><a href="' . Html::escapeHTML($url) . '">' . __('Read more') . '</a></p>' .
                '</div>';

            $res .= $item;
        }

        return '<div class="letter-posts">' . $res . '</div>';
    }

    /**
     * Get the CSS of letters.
     */
    public static function css(): string
    {
        $css = My::settings()->getStr('letter_css', false);

        return trim($css) !== '' ? $css : self::defaultCss();
    }

    /**
     * Get the default CSS of letters.
     */
    public static function defaultCss(): string
    {
        $file = My::path() . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'letter.css';

        return is_file($file) ? (string) file_get_contents($file) : '';
    }

    /**
     * Get a complete HTML document for a mail.
     *
     * @param   string  $title      The title of the document
     * @param   string  $content    The HTML content
     */
    public static function mailDocument(string $title, string $content): string
    {
        $lang = App::blog()->settings()->get('system')->getStr('lang');

        return '<!DOCTYPE html>' . "\n" .
            '<html lang="' . Html::escapeHTML($lang !== '' ? $lang : 'en') . '">' . "\n" .
            '<head>' . "\n" .
            '<meta charset="UTF-8">' . "\n" .
            '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n" .
            '<title>' . Html::escapeHTML($title) . '</title>' . "\n" .
            '<style>' . "\n" . str_replace('</', '<\/', self::css()) . "\n" . '</style>' . "\n" .
            '</head>' . "\n" .
            '<body class="dc-letter">' . "\n" .
            $content . "\n" .
            '</body>' . "\n" .
            '</html>' . "\n";
    }

    /**
     * Convert HTML to plain text for the text part of mails.
     */
    public static function toText(string $html): string
    {
        // Remove non content parts
        $text = (string) preg_replace('#<(head|style|script)\b[^>]*>.*?</\1>#is', '', $html);

        // Links: text (url)
        $text = (string) preg_replace_callback(
            '#<a\b[^>]*href=(["\'])(.*?)\1[^>]*>(.*?)</a>#is',
            function (array $m): string {
                $label = trim(Html::decodeEntities(strip_tags($m[3])));
                $url   = Html::decodeEntities($m[2]);

                return $label === '' || $label === $url ? $url : $label . ' (' . $url . ')';
            },
            $text
        );

        // Blocks and lines
        $text = (string) preg_replace('#<br\s*/?>#i', "\n", $text);
        $text = (string) preg_replace('#<li\b[^>]*>#i', "\n- ", $text);
        $text = (string) preg_replace('#<h[1-6]\b[^>]*>#i', "\n\n", $text);
        $text = (string) preg_replace('#</(p|div|h[1-6]|ul|ol|table|tr|blockquote|pre)>#i', "\n\n", $text);

        $text = Html::decodeEntities(strip_tags($text));
        $text = str_replace("\u{00A0}", ' ', $text);

        // Spaces
        $lines = array_map(fn (string $line): string => trim((string) preg_replace('/[ \t]+/', ' ', $line)), explode("\n", $text));
        $text  = (string) preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines));

        return trim($text) . "\n";
    }
}
