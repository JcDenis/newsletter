<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Helper\Html\Form\Checkbox;
use Dotclear\Helper\Html\Form\Email;
use Dotclear\Helper\Html\Form\Fieldset;
use Dotclear\Helper\Html\Form\Form;
use Dotclear\Helper\Html\Form\Input;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Legend;
use Dotclear\Helper\Html\Form\Link;
use Dotclear\Helper\Html\Form\Note;
use Dotclear\Helper\Html\Form\Number;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Form\Select;
use Dotclear\Helper\Html\Form\Submit;
use Dotclear\Helper\Html\Form\Textarea;
use Dotclear\Helper\Html\Html;
use Dotclear\Helper\Process\TraitProcess;
use Dotclear\Interface\Core\BlogWorkspaceInterface;
use Exception;

/**
 * @brief       newsletter backend page: settings of the blog.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class ManageSettings
{
    use TraitProcess;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::MANAGE) && My::canConfigure());
    }

    /**
     * Get a string from POST.
     */
    private static function str(string $name): string
    {
        return isset($_POST[$name]) && is_string($_POST[$name]) ? trim($_POST[$name]) : '';
    }

    /**
     * Get a positive integer from POST.
     */
    private static function int(string $name): int
    {
        return isset($_POST[$name]) && is_numeric($_POST[$name]) ? max(0, (int) $_POST[$name]) : 0;
    }

    public static function process(): bool
    {
        if (!self::status() || empty($_POST['save'])) {
            return self::status();
        }

        try {
            $email = self::str('sender_email');
            if ($email !== '' && Subscribers::cleanEmail($email) === '') {
                throw new Exception(__('Invalid sender email address.'));
            }

            $s = My::settings();
            $s->put('active', !empty($_POST['active']), BlogWorkspaceInterface::NS_BOOL);
            $s->put('sender_name', str_replace(["\r", "\n"], '', self::str('sender_name')), BlogWorkspaceInterface::NS_STRING);
            $s->put('sender_email', $email, BlogWorkspaceInterface::NS_STRING);
            $s->put('auto_confirm', !empty($_POST['auto_confirm']), BlogWorkspaceInterface::NS_BOOL);
            $s->put('posts_content', in_array(self::str('posts_content'), My::postsContentCombo(), true) ? self::str('posts_content') : 'excerpt', BlogWorkspaceInterface::NS_STRING);
            $s->put('posts_length', self::int('posts_length'), BlogWorkspaceInterface::NS_INT);
            $s->put('posts_category', self::int('posts_category'), BlogWorkspaceInterface::NS_INT);
            $s->put('form_text', self::str('form_text'), BlogWorkspaceInterface::NS_STRING);
            $s->put('public_limit', max(1, self::int('public_limit')), BlogWorkspaceInterface::NS_INT);

            // Default CSS is not stored, so it follows the plugin updates
            $css = isset($_POST['letter_css']) && is_string($_POST['letter_css']) ? $_POST['letter_css'] : '';
            $s->put('letter_css', !empty($_POST['letter_css_reset']) || trim($css) === trim(Render::defaultCss()) ? '' : $css, BlogWorkspaceInterface::NS_STRING);

            App::blog()->triggerBlog();

            App::backend()->notices()->addSuccessNotice(__('Settings have been updated.'));
            My::redirect(['part' => 'settings']);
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

        $s = My::settings();

        $categories = ['' => '0'];
        try {
            $categories = array_merge([__('All categories') => '0'], App::backend()->combos()->getCategoriesCombo(App::blog()->getCategories(), false, true));
        } catch (Exception) {
        }

        App::backend()->page()->openModule(
            __('Settings') . ' - ' . My::name(),
            App::backend()->page()->jsConfirmClose('settings-form')
        );

        echo
        App::backend()->page()->breadcrumb([
            Html::escapeHTML(App::blog()->name()) => '',
            My::name()                            => My::manageUrl(),
            __('Settings')                        => '',
        ]) .
        App::backend()->notices()->getNotices() .
        Manage::nav('settings');

        echo (new Form('settings-form'))
            ->method('post')
            ->action(My::manageUrl(['part' => 'settings']))
            ->fields([
                (new Fieldset())
                    ->legend(new Legend(__('Activation')))
                    ->items([
                        (new Para())->items([
                            (new Checkbox('active', $s->getBool('active', false)))
                                ->value(1)
                                ->label(new Label(__('Enable newsletters on this blog'), Label::IL_FT)),
                        ]),
                        (new Note())
                            ->class('form-note')
                            ->text(sprintf(
                                __('Subscription page: %s'),
                                (new Link())->href(Render::subscriptionUrl())->text(Html::escapeHTML(Render::subscriptionUrl()))->render()
                            )),
                    ]),
                (new Fieldset())
                    ->legend(new Legend(__('Mails')))
                    ->items([
                        (new Para())->items([
                            (new Input('sender_name'))
                                ->size(40)
                                ->maxlength(255)
                                ->value(Html::escapeHTML($s->getStr('sender_name', false)))
                                ->placeholder(Html::escapeHTML(App::blog()->name()))
                                ->label(new Label(__('Sender name:'), Label::OL_TF)),
                        ]),
                        (new Para())->items([
                            (new Email('sender_email'))
                                ->size(40)
                                ->maxlength(255)
                                ->value(Html::escapeHTML($s->getStr('sender_email', false)))
                                ->placeholder(Html::escapeHTML(App::config()->adminMailfrom()))
                                ->label(new Label(__('Sender email:'), Label::OL_TF)),
                        ]),
                        (new Note())
                            ->class('form-note')
                            ->text(__('Use an address of the domain of the blog, or mails may be considered as spam.')),
                        (new Para())->items([
                            (new Checkbox('auto_confirm', $s->getBool('auto_confirm', false)))
                                ->value(1)
                                ->label(new Label(__('Subscriptions without confirmation by email'), Label::IL_FT)),
                        ]),
                        (new Note())
                            ->class(['form-note', 'warning'])
                            ->text(__('Without confirmation, anybody can subscribe any address: this is not recommended.')),
                    ]),
                (new Fieldset())
                    ->legend(new Legend(__('Entries in letters')))
                    ->items([
                        (new Para())->items([
                            (new Select('posts_content'))
                                ->items(My::postsContentCombo())
                                ->default(My::postsContent())
                                ->label(new Label(__('Content of entries:'), Label::OL_TF)),
                        ]),
                        (new Para())->items([
                            (new Number('posts_length', 0, 10000, $s->getInt('posts_length', false)))
                                ->label(new Label(__('Maximum length of the content (0 for the whole content in HTML):'), Label::OL_TF)),
                        ]),
                        (new Para())->items([
                            (new Select('posts_category'))
                                ->items($categories)
                                ->default((string) $s->getInt('posts_category', false))
                                ->label(new Label(__('Category of entries proposed for a new letter:'), Label::OL_TF)),
                        ]),
                        (new Para())->items([
                            (new Textarea('letter_css', Html::escapeHTML(Render::css())))
                                ->cols(60)
                                ->rows(10)
                                ->class(['maximal', 'code'])
                                ->label(new Label(__('Style of letters (CSS):'), Label::OL_TF)),
                        ]),
                        (new Para())->items([
                            (new Checkbox('letter_css_reset', false))
                                ->value(1)
                                ->label(new Label(__('Restore the default style'), Label::IL_FT)),
                        ]),
                    ]),
                (new Fieldset())
                    ->legend(new Legend(__('Public pages')))
                    ->items([
                        (new Para())->items([
                            (new Textarea('form_text', Html::escapeHTML($s->getStr('form_text', false))))
                                ->cols(60)
                                ->rows(3)
                                ->class('maximal')
                                ->label(new Label(__('Text of the subscription form:'), Label::OL_TF)),
                        ]),
                        (new Para())->items([
                            (new Number('public_limit', 1, 100, max(1, $s->getInt('public_limit', false))))
                                ->label(new Label(__('Number of letters per page of the archive:'), Label::OL_TF)),
                        ]),
                    ]),
                (new Para())
                    ->class('form-buttons')
                    ->items([
                        (new Submit('save', __('Save'))),
                        App::nonce()->formNonce(),
                        ... My::hiddenFields(['part' => 'settings']),
                    ]),
            ])
            ->render();

        App::backend()->page()->helpBlock(My::id() . '-settings');
        App::backend()->page()->closeModule();
    }
}
