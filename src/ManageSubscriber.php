<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Helper\Html\Form\Checkbox;
use Dotclear\Helper\Html\Form\Form;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Note;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Form\Select;
use Dotclear\Helper\Html\Form\Submit;
use Dotclear\Helper\Html\Form\Textarea;
use Dotclear\Helper\Html\Html;
use Dotclear\Helper\Process\TraitProcess;
use Exception;

/**
 * @brief       newsletter backend page: add subscribers.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class ManageSubscriber
{
    use TraitProcess;

    private static string $emails = '';
    private static string $state  = My::STATE_PENDING;
    private static bool $confirm  = true;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::MANAGE));
    }

    public static function process(): bool
    {
        if (!self::status() || empty($_POST['add'])) {
            return self::status();
        }

        self::$emails  = is_string($_POST['emails'] ?? null) ? $_POST['emails'] : '';
        self::$state   = is_string($_POST['state'] ?? null) && in_array($_POST['state'], [My::STATE_PENDING, My::STATE_ENABLED], true) ? $_POST['state'] : My::STATE_PENDING;
        self::$confirm = !empty($_POST['confirm']);

        try {
            // Addresses can be pasted from anywhere (lines, CSV, mail headers…)
            preg_match_all('/[^\s<>"\',;:()\[\]]+@[^\s<>"\',;:()\[\]]+/u', self::$emails, $m);
            $emails = array_values(array_unique(array_filter(array_map(Subscribers::cleanEmail(...), $m[0]))));
            if ($emails === []) {
                throw new Exception(__('No valid email address.'));
            }

            $send  = self::$state === My::STATE_PENDING && self::$confirm && My::canSend() && My::isActive();
            $added = $exist = $sent = 0;
            foreach ($emails as $email) {
                if (!Subscribers::getByEmail($email)->isEmpty()) {
                    $exist++;

                    continue;
                }

                $id = Subscribers::add($email, self::$state);
                $added++;

                if ($send) {
                    $rs = Subscribers::get($id);
                    Mailer::sendConfirm($rs);
                    Subscribers::setRequested($id);
                    $sent++;
                }
            }

            App::backend()->notices()->addSuccessNotice(
                sprintf(__('One subscriber has been added.', '%d subscribers have been added.', $added), $added) .
                ($exist > 0 ? ' ' . sprintf(__('One address was already subscribed.', '%d addresses were already subscribed.', $exist), $exist) : '') .
                ($sent > 0 ? ' ' . sprintf(__('One confirmation request has been sent.', '%d confirmation requests have been sent.', $sent), $sent) : '')
            );
            My::redirect(['part' => 'subscribers']);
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

        App::backend()->page()->openModule(
            __('Add subscribers') . ' - ' . My::name()
        );

        echo
        App::backend()->page()->breadcrumb([
            Html::escapeHTML(App::blog()->name()) => '',
            My::name()                            => My::manageUrl(),
            __('Subscribers')                     => My::manageUrl(['part' => 'subscribers']),
            __('Add subscribers')                 => '',
        ]) .
        App::backend()->notices()->getNotices() .
        Manage::nav('subscriber');

        echo (new Form('subscribers-form'))
            ->method('post')
            ->action(My::manageUrl(['part' => 'subscriber']))
            ->fields([
                (new Para())->items([
                    (new Textarea('emails', Html::escapeHTML(self::$emails)))
                        ->cols(60)
                        ->rows(10)
                        ->class('maximal')
                        ->required(true)
                        ->label(new Label(__('Email addresses:'), Label::OL_TF)),
                ]),
                (new Note())
                    ->class('form-note')
                    ->text(__('One address per line, or any text containing addresses (a CSV export for example). Invalid and already subscribed addresses are ignored.')),
                (new Para())->items([
                    (new Select('state'))
                        ->items([
                            __('Pending') => My::STATE_PENDING,
                            __('Enabled') => My::STATE_ENABLED,
                        ])
                        ->default(self::$state)
                        ->label(new Label(__('State of new subscribers:'), Label::OL_TF)),
                ]),
                (new Para())->items([
                    (new Checkbox('confirm', self::$confirm))
                        ->value(1)
                        ->label(new Label(__('Send a confirmation request to pending subscribers'), Label::IL_FT)),
                ]),
                (new Note())
                    ->class(['form-note', 'warning'])
                    ->text(__('Only add enabled subscribers who agreed to receive this newsletter.')),
                (new Para())
                    ->class('form-buttons')
                    ->items([
                        (new Submit('add', __('Add'))),
                        App::nonce()->formNonce(),
                        ... My::hiddenFields(['part' => 'subscriber']),
                    ]),
            ])
            ->render();

        App::backend()->page()->helpBlock(My::id() . '-subscriber');
        App::backend()->page()->closeModule();
    }
}
