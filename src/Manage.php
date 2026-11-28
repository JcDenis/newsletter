<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Helper\Html\Form\Div;
use Dotclear\Helper\Html\Form\Form;
use Dotclear\Helper\Html\Form\Hidden;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Link;
use Dotclear\Helper\Html\Form\Note;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Form\Select;
use Dotclear\Helper\Html\Form\Submit;
use Dotclear\Helper\Html\Form\Text;
use Dotclear\Helper\Html\Html;
use Dotclear\Helper\Process\TraitProcess;
use Exception;

/**
 * @brief       newsletter backend page: letters list and parts router.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Manage
{
    use TraitProcess;

    /**
     * Letters list filters.
     */
    private static ?FilterLetters $filter = null;

    /**
     * Letters list.
     */
    private static ?ListingLetters $list = null;

    /**
     * Letters list actions.
     */
    private static ?ActionsLetters $actions = null;

    /**
     * An action has been performed.
     */
    private static bool $action_done = false;

    /**
     * Get current part.
     */
    public static function part(): string
    {
        $part = $_REQUEST['part'] ?? 'letters';

        return in_array($part, ['letters', 'letter', 'subscribers', 'subscriber', 'settings'], true) ? $part : 'letters';
    }

    public static function init(): bool
    {
        self::status(My::checkContext(My::MANAGE));

        return match (self::part()) {
            'letter'      => self::status(self::status() && ManageLetter::init()),
            'subscribers' => self::status(self::status() && ManageSubscribers::init()),
            'subscriber'  => self::status(self::status() && ManageSubscriber::init()),
            'settings'    => self::status(self::status() && ManageSettings::init()),
            default       => self::status(),
        };
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        switch (self::part()) {
            case 'letter':
                return ManageLetter::process();
            case 'subscribers':
                return ManageSubscribers::process();
            case 'subscriber':
                return ManageSubscriber::process();
            case 'settings':
                return ManageSettings::process();
        }

        // Actions
        self::$actions = new ActionsLetters(My::manageUrl([], '&'), ['part' => 'letters']);
        if (self::$actions->process()) {
            self::$action_done = true;

            return true;
        }

        // Filters
        self::$filter = new FilterLetters();
        $params       = self::$filter->params();

        $params['no_content'] = true;

        // Letters list
        try {
            self::$list = new ListingLetters(
                Letters::getLetters($params),
                Letters::getLetters($params, true)->intField(0)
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

        switch (self::part()) {
            case 'letter':
                ManageLetter::render();

                return;
            case 'subscribers':
                ManageSubscribers::render();

                return;
            case 'subscriber':
                ManageSubscriber::render();

                return;
            case 'settings':
                ManageSettings::render();

                return;
        }

        // Actions page
        if (self::$action_done && self::$actions instanceof ActionsLetters) {
            self::$actions->render();

            return;
        }

        App::backend()->page()->openModule(
            My::name(),
            (self::$filter instanceof FilterLetters ? self::$filter->js(My::manageUrl([], '&')) : '') .
            App::backend()->page()->jsLoad('js/_posts_list.js')
        );

        echo
        App::backend()->page()->breadcrumb([
            Html::escapeHTML(App::blog()->name()) => '',
            My::name()                            => '',
        ]) .
        App::backend()->notices()->getNotices() .
        self::nav('letters');

        echo (new Para())
            ->class('top-add')
            ->items([
                (new Link())
                    ->class(['button', 'add'])
                    ->href(My::manageUrl(['part' => 'letter']))
                    ->text(__('New letter')),
            ])
            ->render();

        if (self::$filter instanceof FilterLetters && self::$list instanceof ListingLetters && self::$actions instanceof ActionsLetters) {
            self::$filter->display('admin.plugin.' . My::id(), My::parsedHiddenFields(['part' => 'letters']));

            $page = is_numeric(self::$filter->value('page')) ? (int) self::$filter->value('page') : 1;
            $nb   = is_numeric(self::$filter->value('nb')) ? (int) self::$filter->value('nb') : 30;

            self::$list->display(
                $page,
                $nb,
                str_replace(['%', '__LETTERS_LIST__'], ['%%', '%s'], (new Form('form-entries'))
                    ->method('post')
                    ->action(My::manageUrl())
                    ->fields([
                        (new Text(null, '__LETTERS_LIST__')),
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
                                            ->label(new Label(__('Selected letters action:'), Label::OL_TF)),
                                        (new Submit('do-action', __('ok'))),
                                        App::nonce()->formNonce(),
                                        ... My::hiddenFields(array_filter(self::$filter->values(), is_string(...))),
                                        (new Hidden(['part'], 'letters')),
                                    ]),
                            ]),
                    ])
                    ->render()),
                self::$filter->show()
            );
        }

        App::backend()->page()->helpBlock(My::id() . '-letters');
        App::backend()->page()->closeModule();
    }

    /**
     * Get the navigation between the parts of the plugin.
     *
     * Also warns when newsletters are disabled on the blog.
     *
     * @param   string  $current    The current part
     */
    public static function nav(string $current): string
    {
        $parts = [
            'letters'     => __('Letters'),
            'subscribers' => __('Subscribers'),
        ];
        if (My::canConfigure()) {
            $parts['settings'] = __('Settings');
        }

        $links = [];
        foreach ($parts as $part => $title) {
            $links[] = $part === $current ?
                (new Text('strong', Html::escapeHTML($title))) :
                (new Link())->href(My::manageUrl(['part' => $part]))->text(Html::escapeHTML($title));
        }

        $res = (new Para())
            ->class('newsletter-nav')
            ->separator(' - ')
            ->items($links)
            ->render();

        if (!My::isActive()) {
            $res .= (new Note())
                ->class('warning')
                ->text(My::canConfigure() ?
                    __('Newsletters are disabled on this blog. Enable them in the settings.') :
                    __('Newsletters are disabled on this blog.'))
                ->render();
        }

        return $res;
    }
}
