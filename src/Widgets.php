<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Helper\Html\Html;
use Dotclear\Plugin\widgets\WidgetsElement;
use Dotclear\Plugin\widgets\WidgetsStack;
use Dotclear\Schema\Extension\Post;

/**
 * @brief       newsletter widgets.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Widgets
{
    /**
     * Widgets registration.
     */
    public static function init(WidgetsStack $w): void
    {
        $w
            ->create(
                'newsletterForm',
                __('Newsletter: subscription'),
                self::subscription(...),
                null,
                __('Subscription form to the newsletter')
            )
            ->addTitle(__('Newsletter'))
            ->setting('inwidget', __('Show the form in the widget (or a link to the subscription page)'), 1, 'check')
            ->addHomeOnly()
            ->addContentOnly()
            ->addClass()
            ->addOffline();

        $w
            ->create(
                'newsletterLetters',
                __('Newsletter: last letters'),
                self::letters(...),
                null,
                __('List of the last letters')
            )
            ->addTitle(__('Last letters'))
            ->setting('limit', __('Letters limit:'), '5')
            ->addHomeOnly()
            ->addContentOnly()
            ->addClass()
            ->addOffline();
    }

    /**
     * Subscription widget.
     */
    public static function subscription(WidgetsElement $w): string
    {
        if ($w->getOffline() || !My::isActive() || !$w->checkHomeOnly(App::url()->getType())) {
            return '';
        }

        $content = $w->get('inwidget') ?
            FrontendTemplate::form('newsletter-widget') :
            '<p><a href="' . Html::escapeHTML(Render::subscriptionUrl()) . '">' . __('Subscribe to the newsletter') . '</a></p>';

        return $w->renderDiv(
            $w->getContentOnly(),
            'newsletter-widget ' . $w->getClass(),
            '',
            ($w->getTitle() !== '' ? $w->renderTitle(Html::escapeHTML($w->getTitle())) : '') . $content
        );
    }

    /**
     * Last letters widget.
     */
    public static function letters(WidgetsElement $w): string
    {
        if ($w->getOffline() || !My::isActive() || !$w->checkHomeOnly(App::url()->getType())) {
            return '';
        }

        $limit = is_numeric($limit = $w->get('limit')) ? max(1, (int) $limit) : 5;
        $rs    = Letters::getLetters([
            'no_content' => true,
            'order'      => 'post_dt DESC',
            'limit'      => $limit,
            'sql'        => 'AND post_password IS NULL ',
        ]);
        if ($rs->isEmpty()) {
            return '';
        }

        $items = '';
        while ($rs->fetch()) {
            $items .= '<li><a href="' . Html::escapeHTML(Post::getURL($rs)) . '">' . Html::escapeHTML($rs->strField('post_title')) . '</a></li>';
        }

        return $w->renderDiv(
            $w->getContentOnly(),
            'newsletter-letters ' . $w->getClass(),
            '',
            ($w->getTitle() !== '' ? $w->renderTitle(Html::escapeHTML($w->getTitle())) : '') .
            '<ul>' . $items . '</ul>' .
            '<p class="newsletter-all"><a href="' . Html::escapeHTML(FrontendTemplate::lettersUrl()) . '">' . __('All letters') . '</a></p>'
        );
    }
}
