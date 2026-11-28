<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use ArrayObject;
use Dotclear\App;
use Dotclear\Core\Backend\Action\Actions;
use Dotclear\Helper\Html\Form\Link;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Html;
use Exception;

/**
 * @brief       newsletter subscribers list actions.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class ActionsSubscribers extends Actions
{
    /**
     * Prefix of entries keys (numeric keys are integers in PHP).
     *
     * @var     string  KEY_PREFIX
     */
    private const KEY_PREFIX = 's';

    protected bool $use_render = true;

    /**
     * @param   null|string             $uri            The form uri
     * @param   array<string, string>   $redirect_args  The redirection arguments
     */
    public function __construct(?string $uri, array $redirect_args = [])
    {
        parent::__construct($uri, $redirect_args);

        $this->redirect_fields = [
            'state', 'q', 'sortby', 'order', 'page', 'nb',
        ];
        $this->caller_title = __('Subscribers');

        $this->loadDefaults();
    }

    /**
     * Set subscribers actions.
     */
    protected function loadDefaults(): void
    {
        $this->addAction(
            [__('State') => [
                __('Enable')            => 'newsletter_enable',
                __('Suspend')           => 'newsletter_suspend',
                __('Set as pending')    => 'newsletter_pending',
                __('Disable')           => 'newsletter_disable',
            ]],
            self::doChangeState(...)
        );
        $this->addAction(
            [__('Mail') => [
                __('Send a confirmation request') => 'newsletter_confirm',
            ]],
            self::doSendConfirm(...)
        );
        $this->addAction(
            [__('Delete') => [
                __('Delete') => 'delete',
            ]],
            self::doDelete(...)
        );

        # --BEHAVIOR-- adminNewsletterSubscribersActions -- ActionsSubscribers
        App::behavior()->callBehavior('adminNewsletterSubscribersActions', $this);
    }

    public function beginPage(string $breadcrumb = '', string $head = ''): void
    {
        App::backend()->page()->openModule(My::name(), $head);
        echo
        $breadcrumb .
        (new Para())->items([
            (new Link())
                ->class('back')
                ->href($this->getRedirection(true))
                ->text(__('Back to subscribers list')),
        ])->render();
    }

    public function endPage(): void
    {
        App::backend()->page()->closeModule();
    }

    public function error(Exception $e): void
    {
        App::error()->add($e->getMessage());
        $this->beginPage(
            App::backend()->page()->breadcrumb([
                Html::escapeHTML(App::blog()->name()) => '',
                $this->getCallerTitle()               => $this->getRedirection(true),
                __('Subscribers actions')             => '',
            ])
        );
        $this->endPage();
    }

    /**
     * Fetch selected subscribers.
     *
     * @param   ArrayObject<int|string, mixed>  $from   The POST values
     */
    protected function fetchEntries(ArrayObject $from): void
    {
        $ids = [];
        if (!empty($from['entries']) && is_array($from['entries'])) {
            foreach ($from['entries'] as $v) {
                // ids come from the list (numbers) or from the actions page (prefixed keys)
                $v = is_string($v) ? ltrim($v, self::KEY_PREFIX) : $v;
                if (is_numeric($v)) {
                    $ids[] = (int) $v;
                }
            }
        }

        $rs = Subscribers::getSubscribers(['subscriber_id' => $ids === [] ? [0] : $ids]);
        while ($rs->fetch()) {
            $this->entries[self::KEY_PREFIX . $rs->intField('subscriber_id')] = $rs->strField('email');
        }
        $rs->moveStart();

        $this->rs = $rs;
    }

    /**
     * Get selected subscribers ids (without the prefix of keys).
     *
     * @return  array<int, string>
     */
    public function getIDs(): array
    {
        return array_map(fn (string $key): string => ltrim($key, self::KEY_PREFIX), array_keys($this->entries));
    }

    /**
     * Get selected subscribers ids.
     *
     * @return  array<int, int>
     */
    private static function ids(Actions $ap): array
    {
        $ids = array_values(array_filter(array_map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $ap->getIDs())));
        if ($ids === []) {
            throw new Exception(__('No subscriber selected'));
        }

        return $ids;
    }

    /**
     * Change state of subscribers.
     *
     * @param   ArrayObject<string, mixed>  $post   The POST values
     */
    public static function doChangeState(Actions $ap, ArrayObject $post): void
    {
        $state = match ($ap->getAction()) {
            'newsletter_enable'  => My::STATE_ENABLED,
            'newsletter_suspend' => My::STATE_SUSPENDED,
            'newsletter_pending' => My::STATE_PENDING,
            default              => My::STATE_DISABLED,
        };

        Subscribers::setState(self::ids($ap), $state);

        App::backend()->notices()->addSuccessNotice(sprintf(__('Selected subscribers are now: %s.'), mb_strtolower(My::stateName($state))));
        $ap->redirect(true);
    }

    /**
     * Send a confirmation request to pending subscribers.
     *
     * @param   ArrayObject<string, mixed>  $post   The POST values
     */
    public static function doSendConfirm(Actions $ap, ArrayObject $post): void
    {
        if (!My::canSend() || !My::isActive()) {
            throw new Exception(__('You are not allowed to send letters.'));
        }

        $count = 0;
        $rs    = Subscribers::getSubscribers(['subscriber_id' => self::ids($ap), 'state' => My::STATE_PENDING]);
        while ($rs->fetch()) {
            Mailer::sendConfirm($rs);
            Subscribers::setRequested($rs->intField('subscriber_id'));
            $count++;
        }

        App::backend()->notices()->addSuccessNotice(sprintf(__('One confirmation request has been sent.', '%d confirmation requests have been sent.', $count), $count));
        $ap->redirect(true);
    }

    /**
     * Delete subscribers.
     *
     * @param   ArrayObject<string, mixed>  $post   The POST values
     */
    public static function doDelete(Actions $ap, ArrayObject $post): void
    {
        Subscribers::delete(self::ids($ap));

        App::backend()->notices()->addSuccessNotice(__('Selected subscribers have been deleted.'));
        $ap->redirect(false);
    }
}
