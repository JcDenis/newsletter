<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Helper\Html\Form\Div;
use Dotclear\Helper\Html\Form\Form;
use Dotclear\Helper\Html\Form\Hidden;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Link;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Form\Select;
use Dotclear\Helper\Html\Form\Submit;
use Dotclear\Helper\Html\Form\Text;
use Dotclear\Helper\Html\Html;
use Dotclear\Helper\Process\TraitProcess;
use Exception;

/**
 * @brief       newsletter backend page: subscribers list.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class ManageSubscribers
{
    use TraitProcess;

    private static ?FilterSubscribers $filter = null;
    private static ?ListingSubscribers $list  = null;
    private static ?ActionsSubscribers $actions = null;
    private static bool $action_done          = false;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::MANAGE));
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        // Actions
        self::$actions = new ActionsSubscribers(My::manageUrl([], '&'), ['part' => 'subscribers']);
        if (self::$actions->process()) {
            self::$action_done = true;

            return true;
        }

        // Filters
        self::$filter = new FilterSubscribers();
        $params       = self::$filter->params();

        // Export (filtered list, all pages)
        if (!empty($_POST['export'])) {
            $csv = Subscribers::toCsv($params);
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="newsletter-' . App::blog()->id() . '-' . date('Ymd') . '.csv"');
            header('Content-Length: ' . strlen($csv));
            echo $csv;
            exit;
        }

        // Subscribers list
        try {
            self::$list = new ListingSubscribers(
                Subscribers::getSubscribers($params),
                Subscribers::getSubscribers($params, true)->intField(0)
            );
        } catch (Exception $e) {
            App::error()->add($e->getMessage());
        }

        return true;
    }

    public static function render(): void
    {
        if (!self::status()) {
            return;
        }

        // Actions page
        if (self::$action_done && self::$actions instanceof ActionsSubscribers) {
            self::$actions->render();

            return;
        }

        $url = My::manageUrl(['part' => 'subscribers'], '&');

        App::backend()->page()->openModule(
            __('Subscribers') . ' - ' . My::name(),
            (self::$filter instanceof FilterSubscribers ? self::$filter->js($url) : '') .
            App::backend()->page()->jsLoad('js/_posts_list.js')
        );

        echo
        App::backend()->page()->breadcrumb([
            Html::escapeHTML(App::blog()->name()) => '',
            My::name()                            => My::manageUrl(),
            __('Subscribers')                     => '',
        ]) .
        App::backend()->notices()->getNotices() .
        Manage::nav('subscribers');

        echo (new Para())
            ->class('top-add')
            ->items([
                (new Link())
                    ->class(['button', 'add'])
                    ->href(My::manageUrl(['part' => 'subscriber']))
                    ->text(__('Add subscribers')),
            ])
            ->render();

        if (self::$filter instanceof FilterSubscribers && self::$list instanceof ListingSubscribers && self::$actions instanceof ActionsSubscribers) {
            self::$filter->display('admin.plugin.' . My::id(), My::parsedHiddenFields(['part' => 'subscribers']));

            $page   = is_numeric(self::$filter->value('page')) ? (int) self::$filter->value('page') : 1;
            $nb     = is_numeric(self::$filter->value('nb')) ? (int) self::$filter->value('nb') : 30;
            $hidden = My::hiddenFields(array_filter(self::$filter->values(), is_string(...)));

            self::$list->display(
                $page,
                $nb,
                str_replace(['%', '__SUBSCRIBERS_LIST__'], ['%%', '%s'], (new Form('form-entries'))
                    ->method('post')
                    ->action(My::manageUrl())
                    ->fields([
                        (new Text(null, '__SUBSCRIBERS_LIST__')),
                        (new Div())
                            ->class('two-cols')
                            ->items([
                                (new Para())
                                    ->class(['col', 'checkboxes-helpers']),
                                (new Para())
                                    ->class(['col', 'right', 'form-buttons'])
                                    ->items([
                                        (new Select('action'))
                                            ->items(self::$actions->getCombo())
                                            ->label(new Label(__('Selected subscribers action:'), Label::OL_TF)),
                                        (new Submit('do-action', __('ok'))),
                                        App::nonce()->formNonce(),
                                        ... $hidden,
                                        (new Hidden(['part'], 'subscribers')),
                                    ]),
                            ]),
                    ])
                    ->render()),
                self::$filter->show()
            );

            if (self::$list->getCount() > 0) {
                echo (new Form('form-export'))
                    ->method('post')
                    ->action(My::manageUrl())
                    ->fields([
                        (new Para())->items([
                            (new Submit('export', __('Export these subscribers (CSV)'))),
                            App::nonce()->formNonce(),
                            ... $hidden,
                            (new Hidden(['part'], 'subscribers')),
                        ]),
                    ])
                    ->render();
            }
        }

        App::backend()->page()->helpBlock(My::id() . '-subscribers');
        App::backend()->page()->closeModule();
    }
}
