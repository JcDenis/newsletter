<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use ArrayObject;
use Dotclear\App;
use Dotclear\Core\Backend\Listing\Listing;
use Dotclear\Core\Backend\Listing\Pager;
use Dotclear\Helper\Date;
use Dotclear\Helper\Html\Form\Caption;
use Dotclear\Helper\Html\Form\Checkbox;
use Dotclear\Helper\Html\Form\Component;
use Dotclear\Helper\Html\Form\Div;
use Dotclear\Helper\Html\Form\Note;
use Dotclear\Helper\Html\Form\Table;
use Dotclear\Helper\Html\Form\Tbody;
use Dotclear\Helper\Html\Form\Td;
use Dotclear\Helper\Html\Form\Th;
use Dotclear\Helper\Html\Form\Thead;
use Dotclear\Helper\Html\Form\Tr;
use Dotclear\Helper\Html\Html;

/**
 * @brief       newsletter subscribers list.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class ListingSubscribers extends Listing
{
    /**
     * Display subscribers list.
     *
     * @param   int     $page           The current page
     * @param   int     $nb_per_page    The number of subscribers per page
     * @param   string  $enclose_block  The enclose block (with %s)
     * @param   bool    $filter         The list is filtered
     */
    public function display(int $page, int $nb_per_page, string $enclose_block = '', bool $filter = false): void
    {
        if ($this->rs->isEmpty()) {
            echo (new Note())
                ->class('info')
                ->text($filter ? __('No subscriber matches the filter') : __('No subscriber'))
                ->render();

            return;
        }

        $pager = new Pager($page, $this->rs_count, $nb_per_page, 10);

        /**
         * @var ArrayObject<string, Component>
         */
        $cols = new ArrayObject([
            'email' => (new Th())
                ->scope('col')
                ->colspan(2)
                ->class('first')
                ->text(__('Email')),
            'state' => (new Th())
                ->scope('col')
                ->text(__('State')),
            'subscribed' => (new Th())
                ->scope('col')
                ->text(__('Subscription')),
            'lastsent' => (new Th())
                ->scope('col')
                ->text(__('Last letter')),
        ]);

        $this->userColumns(My::id() . '_subscribers', $cols);

        $selected = isset($_POST['entries']) && is_array($_POST['entries']) ? $_POST['entries'] : [];
        $lines    = [];
        while ($this->rs->fetch()) {
            $lines[] = $this->subscriberLine(in_array((string) $this->rs->intField('subscriber_id'), $selected, true));
        }

        $table = (new Div())
            ->class('table-outer')
            ->items([
                (new Table())
                    ->class('maximal')
                    ->caption(new Caption(
                        $filter ?
                        sprintf(__('List of %s subscribers matching the filter.'), $this->rs_count) :
                        sprintf(__('List of subscribers (%s)'), $this->rs_count)
                    ))
                    ->items([
                        (new Thead())
                            ->rows([
                                (new Tr())
                                    ->items(iterator_to_array($cols)),
                            ]),
                        (new Tbody())
                            ->rows($lines),
                    ]),
            ])
            ->render();

        echo
        $pager->getLinks() .
        ($enclose_block !== '' ? sprintf($enclose_block, $table) : $table) .
        $pager->getLinks();
    }

    /**
     * Get subscriber line.
     *
     * @param   bool    $checked    The line is checked
     */
    private function subscriberLine(bool $checked): Tr
    {
        $id      = $this->rs->intField('subscriber_id');
        $state   = $this->rs->strField('state');
        $user_tz = is_string($user_tz = App::auth()->getInfo('user_tz')) ? $user_tz : 'UTC';
        $date    = fn (string $dt): string => $dt === '' ? '-' : Html::escapeHTML(Date::dt2str(__('%Y-%m-%d %H:%M'), $dt . ' UTC', $user_tz));

        /**
         * @var ArrayObject<string, Component>
         */
        $cols = new ArrayObject([
            'check' => (new Td())
                ->class('nowrap')
                ->items([
                    (new Checkbox(['entries[]'], $checked))
                        ->value($id)
                        ->title(__('Select this subscriber')),
                ]),
            'email' => (new Td())
                ->class('maximal')
                ->text(Html::escapeHTML($this->rs->strField('email'))),
            'state' => (new Td())
                ->class(['nowrap', 'newsletter-' . $state])
                ->text(Html::escapeHTML(My::stateName($state))),
            'subscribed' => (new Td())
                ->class(['nowrap', 'count'])
                ->text($date($this->rs->strField('subscribed'))),
            'lastsent' => (new Td())
                ->class(['nowrap', 'count'])
                ->text($date($this->rs->strField('lastsent'))),
        ]);

        $this->userColumns(My::id() . '_subscribers', $cols, true);

        return (new Tr())
            ->id('s' . $id)
            ->class(['line', $state === My::STATE_ENABLED ? '' : 'offline'])
            ->items(iterator_to_array($cols));
    }
}
