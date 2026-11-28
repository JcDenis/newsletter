<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Core\Backend\Action\ActionsPosts;
use Dotclear\Core\Backend\Action\ActionsPostsDefault;
use Dotclear\Helper\Html\Form\Link;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Html;
use Exception;

/**
 * @brief       newsletter letters list actions.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class ActionsLetters extends ActionsPosts
{
    protected bool $use_render = true;

    /**
     * @param   null|string             $uri            The form uri
     * @param   array<string, string>   $redirect_args  The redirection arguments
     */
    public function __construct(?string $uri, array $redirect_args = [])
    {
        parent::__construct($uri, $redirect_args);

        $this->redirect_fields = [
            'user_id', 'status', 'q', 'sortby', 'order', 'page', 'nb',
        ];
        $this->caller_title = __('Letters');
    }

    public function loadDefaults(): void
    {
        if (App::auth()->check(App::auth()->makePermissions([
            App::auth()::PERMISSION_PUBLISH,
            App::auth()::PERMISSION_CONTENT_ADMIN,
        ]), App::blog()->id())) {
            $this->addAction(
                [__('Status') => App::status()->post()->action()],
                ActionsPostsDefault::doChangePostStatus(...)
            );
        }

        if (App::auth()->check(App::auth()->makePermissions([
            App::auth()::PERMISSION_DELETE,
            App::auth()::PERMISSION_CONTENT_ADMIN,
        ]), App::blog()->id())) {
            $this->addAction(
                [__('Delete') => [
                    __('Delete') => 'delete',
                ]],
                ActionsPostsDefault::doDeletePost(...)
            );
        }

        # --BEHAVIOR-- adminNewsletterLettersActions -- ActionsLetters
        App::behavior()->callBehavior('adminNewsletterLettersActions', $this);
    }

    public function beginPage(string $breadcrumb = '', string $head = ''): void
    {
        App::backend()->page()->openModule(
            My::name(),
            App::backend()->page()->jsLoad('js/_posts_actions.js') .
            $head
        );
        echo
        $breadcrumb .
        (new Para())->items([
            (new Link())
                ->class('back')
                ->href($this->getRedirection(true))
                ->text(__('Back to letters list')),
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
                __('Letters actions')                 => '',
            ])
        );
        $this->endPage();
    }

    public function process()
    {
        $this->from['post_type'] = My::POST_TYPE;

        return parent::process();
    }
}
