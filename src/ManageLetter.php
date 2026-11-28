<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Dotclear\Helper\Date;
use Dotclear\Helper\Html\Form\Btn;
use Dotclear\Helper\Html\Form\Checkbox;
use Dotclear\Helper\Html\Form\Div;
use Dotclear\Helper\Html\Form\Email;
use Dotclear\Helper\Html\Form\Fieldset;
use Dotclear\Helper\Html\Form\Form;
use Dotclear\Helper\Html\Form\Hidden;
use Dotclear\Helper\Html\Form\Img;
use Dotclear\Helper\Html\Form\Input;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Legend;
use Dotclear\Helper\Html\Form\Li;
use Dotclear\Helper\Html\Form\Link;
use Dotclear\Helper\Html\Form\Note;
use Dotclear\Helper\Html\Form\Optgroup;
use Dotclear\Helper\Html\Form\Option;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Form\Select;
use Dotclear\Helper\Html\Form\Span;
use Dotclear\Helper\Html\Form\Submit;
use Dotclear\Helper\Html\Form\Text;
use Dotclear\Helper\Html\Form\Textarea;
use Dotclear\Helper\Html\Form\Ul;
use Dotclear\Helper\Html\Html;
use Dotclear\Helper\Network\Http;
use Dotclear\Helper\Process\TraitProcess;
use Exception;

/**
 * @brief       newsletter backend page: letter edition and sending.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class ManageLetter
{
    use TraitProcess;

    /**
     * Number of entries proposed to be added to a letter.
     *
     * @var     int     POSTS_LIMIT
     */
    public const POSTS_LIMIT = 50;

    private static ?MetaRecord $post = null;
    private static int $post_id       = 0;
    private static string $post_format  = '';
    private static string $post_url     = '';
    private static string $post_lang    = '';
    private static string $post_title   = '';
    private static string $post_content = '';
    private static int $post_status     = 0;
    private static bool $can_edit       = false;
    private static bool $can_publish    = false;
    private static bool $can_delete     = false;

    /**
     * @var     array<int, int>     $posts_ids
     */
    private static array $posts_ids = [];

    /**
     * @var     array<string, string>   $available_formats
     */
    private static array $available_formats = [];

    /**
     * @var     array<array-key, Optgroup|Option>   $lang_combo
     */
    private static array $lang_combo = [];

    public static function init(): bool
    {
        if (!My::checkContext(My::MANAGE)) {
            return self::status(false);
        }

        $user_tz = is_string($user_tz = App::auth()->getInfo('user_tz')) ? $user_tz : 'UTC';
        Date::setTZ($user_tz);

        self::$post_format = App::auth()->prefs()->get('interface')->getStr('post_format', false);
        self::$post_lang   = is_string($post_lang = App::auth()->getInfo('user_lang')) ? $post_lang : '';
        // New letters are not published: they are published when they are sent
        self::$post_status = App::status()->post()::UNPUBLISHED;

        self::$can_edit    = My::canManage();
        self::$can_publish = App::auth()->check(App::auth()->makePermissions([
            App::auth()::PERMISSION_PUBLISH,
            App::auth()::PERMISSION_CONTENT_ADMIN,
        ]), App::blog()->id());

        $available_formats = [];
        foreach (App::formater()->getFormaters() as $formats) {
            foreach ($formats as $format) {
                $available_formats[App::formater()->getFormaterName($format)] = $format;
            }
        }
        self::$available_formats = $available_formats;
        if (!in_array(self::$post_format, $available_formats, true)) {
            self::$post_format = 'xhtml';
        }

        self::$lang_combo = App::backend()->combos()->getLangsCombo(
            App::blog()->getLangs(['order_by' => 'nb_post', 'order' => 'desc']),
            true,
            true
        );

        // Get letter
        $letter_id = isset($_REQUEST['id']) && is_numeric($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
        if ($letter_id > 0) {
            $post = Letters::getLetter($letter_id);
            if ($post->isEmpty()) {
                App::backend()->notices()->addErrorNotice(__('This letter does not exist.'));
                My::redirect();
            }

            self::$post         = $post;
            self::$post_id      = $post->intField('post_id');
            self::$post_format  = $post->strField('post_format');
            self::$post_url     = $post->strField('post_url');
            self::$post_lang    = $post->strField('post_lang');
            self::$post_title   = $post->strField('post_title');
            self::$post_content = $post->strField('post_content');
            self::$post_status  = $post->intField('post_status');
            self::$can_edit     = self::$can_edit && (bool) $post->isEditable();
            self::$can_delete   = (bool) $post->isDeletable();
            self::$posts_ids    = Letters::getPostsIds(self::$post_id);
        } else {
            self::$post_content = Render::defaultContent(self::$post_format);

            // New letter: recent entries are proposed
            $rs = Letters::getRecentPosts();
            while ($rs->fetch()) {
                self::$posts_ids[] = $rs->intField('post_id');
            }
        }

        return self::status(true);
    }

    public static function process(): bool
    {
        if (!self::status() || !self::$can_edit || $_POST === []) {
            return self::status();
        }

        try {
            if (!empty($_POST['delete']) && self::$can_delete && self::$post_id > 0) {
                self::deleteLetter();
            } elseif (!empty($_POST['save'])) {
                self::saveLetter();
            } elseif (!empty($_POST['test']) && self::$post instanceof MetaRecord) {
                self::testLetter(self::$post);
            }
        } catch (Exception $e) {
            App::error()->add($e->getMessage());
        }

        return true;
    }

    /**
     * Get a string from POST.
     */
    private static function str(string $name): string
    {
        return isset($_POST[$name]) && is_string($_POST[$name]) ? $_POST[$name] : '';
    }

    /**
     * Get integers from POST.
     *
     * @return  array<int, int>
     */
    private static function ints(string $name): array
    {
        $values = isset($_POST[$name]) && is_array($_POST[$name]) ? $_POST[$name] : [];

        return array_values(array_filter(array_map(fn (mixed $v): int => is_numeric($v) ? (int) $v : 0, $values)));
    }

    /**
     * Delete current letter.
     */
    private static function deleteLetter(): void
    {
        # --BEHAVIOR-- adminBeforeNewsletterLetterDelete -- int
        App::behavior()->callBehavior('adminBeforeNewsletterLetterDelete', self::$post_id);

        App::blog()->delPost(self::$post_id);

        App::backend()->notices()->addSuccessNotice(__('Letter has been deleted.'));
        My::redirect();
    }

    /**
     * Create or update current letter.
     */
    private static function saveLetter(): void
    {
        self::$post_title   = self::str('post_title');
        self::$post_content = self::str('post_content');
        self::$post_format  = in_array(self::str('post_format'), self::$available_formats, true) ? self::str('post_format') : 'xhtml';
        self::$post_lang    = self::str('post_lang');
        self::$post_url     = self::str('post_url');
        if (self::$can_publish && isset($_POST['post_status']) && is_numeric($_POST['post_status'])) {
            self::$post_status = (int) $_POST['post_status'];
        }

        // Entries: the kept ones, then the added ones
        self::$posts_ids = array_values(array_unique(array_merge(self::ints('posts_keep'), self::ints('posts_add'))));

        if (trim(self::$post_title) === '') {
            throw new Exception(__('No letter title'));
        }

        $excerpt = $excerpt_xhtml = $content_xhtml = '';
        $content = self::$post_content;
        App::blog()->setPostContent(self::$post_id, self::$post_format, self::$post_lang, $excerpt, $excerpt_xhtml, $content, $content_xhtml);

        $cur = App::blog()->openPostCursor();
        $cur->setStrField('post_type', My::POST_TYPE);
        $cur->setStrField('post_title', self::$post_title);
        $cur->setStrField('post_format', self::$post_format);
        $cur->setStrField('post_lang', self::$post_lang);
        $cur->setStrField('post_content', $content);
        $cur->setStrField('post_content_xhtml', $content_xhtml);
        $cur->setIntField('post_status', self::$post_status);
        $cur->setIntField('post_open_comment', 0);
        $cur->setIntField('post_open_tb', 0);
        if (self::$post_id > 0 && isset($_POST['post_url'])) {
            $cur->setField('post_url', self::$post_url !== '' ? self::$post_url : null);
        }

        // Back to UTC in order to keep UTC datetime for creadt/upddt
        Date::setTZ('UTC');

        if (self::$post_id > 0) {
            # --BEHAVIOR-- adminBeforeNewsletterLetterUpdate -- Cursor, int
            App::behavior()->callBehavior('adminBeforeNewsletterLetterUpdate', $cur, self::$post_id);

            App::blog()->updPost(self::$post_id, $cur);
            Letters::setPostsIds(self::$post_id, self::$posts_ids);

            # --BEHAVIOR-- adminAfterNewsletterLetterUpdate -- Cursor, int
            App::behavior()->callBehavior('adminAfterNewsletterLetterUpdate', $cur, self::$post_id);

            App::backend()->notices()->addSuccessNotice(__('Letter has been updated.'));
            My::redirect(['part' => 'letter', 'id' => self::$post_id]);
        } else {
            $cur->setStrField('user_id', (string) App::auth()->userID());

            # --BEHAVIOR-- adminBeforeNewsletterLetterCreate -- Cursor
            App::behavior()->callBehavior('adminBeforeNewsletterLetterCreate', $cur);

            $id = App::blog()->addPost($cur);
            Letters::setPostsIds($id, self::$posts_ids);

            # --BEHAVIOR-- adminAfterNewsletterLetterCreate -- Cursor, int
            App::behavior()->callBehavior('adminAfterNewsletterLetterCreate', $cur, $id);

            App::backend()->notices()->addSuccessNotice(__('Letter has been created.'));
            My::redirect(['part' => 'letter', 'id' => $id]);
        }
    }

    /**
     * Send a test of current letter.
     */
    private static function testLetter(MetaRecord $letter): void
    {
        if (!My::canSend()) {
            throw new Exception(__('You are not allowed to send letters.'));
        }

        $email = Subscribers::cleanEmail(self::str('test_email'));
        if ($email === '') {
            throw new Exception(__('Invalid email address.'));
        }

        Mailer::sendTest($letter, $email);

        App::backend()->notices()->addSuccessNotice(sprintf(__('A test has been sent to %s.'), $email));
        My::redirect(['part' => 'letter', 'id' => self::$post_id], '#letter-send');
    }

    public static function render(): void
    {
        if (!self::status()) {
            return;
        }

        // Editor
        $admin_post_behavior = '';
        $post_editor         = App::auth()->prefs()->get('interface')->get('editor');
        if (is_array($post_editor) && !empty($post_editor[self::$post_format]) && is_string($post_editor[self::$post_format])) {
            # --BEHAVIOR-- adminPostEditor -- string, string, array<int,string>, string
            $admin_post_behavior = App::behavior()->callBehavior(
                'adminPostEditor',
                $post_editor[self::$post_format],
                'newsletter',
                ['#post_content'],
                self::$post_format
            );
        }

        App::backend()->page()->openModule(
            (self::$post_id > 0 ? __('Edit letter') : __('New letter')) . ' - ' . My::name(),
            App::backend()->page()->jsModal() .
            $admin_post_behavior .
            App::backend()->page()->jsConfirmClose('entry-form') .
            App::backend()->page()->jsJson('newsletter_send', [
                'id'          => self::$post_id,
                'confirm'     => __('Send this letter to all the enabled subscribers?'),
                'progress'    => __('%1$d sent, %2$d remaining…'),
                'done'        => __('The letter has been sent.'),
                'stopped'     => __('Sending stopped. You can resume it later.'),
                'error'       => __('Error:'),
                'interrupted' => __('Sending interrupted. You can resume it later.'),
            ]) .
            My::jsLoad('backend') .
            My::cssLoad('backend')
        );

        echo
        App::backend()->page()->breadcrumb([
            Html::escapeHTML(App::blog()->name()) => '',
            My::name()                            => My::manageUrl(),
            (self::$post_id > 0 ? '&ldquo;' . Html::escapeHTML(trim(Html::clean(self::$post_title))) . '&rdquo;' : __('New letter')) => '',
        ]) .
        App::backend()->notices()->getNotices() .
        Manage::nav('letter');

        if (self::$post instanceof MetaRecord && !App::status()->post()->isRestricted(self::$post_status)) {
            echo (new Para())->items([
                (new Link())
                    ->class(['onblog_link', 'outgoing'])
                    ->href(Render::letterUrl(self::$post))
                    ->text(__('Go to this letter on the site') . ' ' . (new Img('images/outgoing-link.svg'))->alt('')->render()),
            ])->render();
        }

        if (self::$can_edit) {
            self::renderLetterForm();
        } else {
            echo (new Note())
                ->class('warning')
                ->text(__('You are not allowed to edit this letter.'))
                ->render();
        }

        if (self::$post instanceof MetaRecord) {
            self::renderSend();
        }

        App::backend()->page()->helpBlock(My::id() . '-letter');
        App::backend()->page()->closeModule();
    }

    /**
     * Render letter form.
     */
    private static function renderLetterForm(): void
    {
        $buttons = [
            (new Submit(['save'], __('Save') . ' (s)'))
                ->accesskey('s'),
        ];
        if (self::$post instanceof MetaRecord) {
            $preview_url = App::blog()->url() .
                App::url()->getURLFor(
                    'newsletter_preview',
                    App::auth()->userID() . '/' .
                    Http::browserUID(App::config()->masterKey() . App::auth()->userID() . App::auth()->cryptLegacy((string) App::auth()->userID())) .
                    '/' . self::$post->strField('post_url')
                );
            $buttons[] = (new Link('post-preview'))
                ->href($preview_url)
                ->class(['button', 'modal'])
                ->accesskey('p')
                ->text(__('Preview') . ' (p)');
            $buttons[] = (new Hidden(['id'], (string) self::$post_id));
        }
        if (self::$can_delete) {
            $buttons[] = (new Submit(['delete'], __('Delete')))
                ->class('delete');
        }

        $sidebar = [
            (new Para())->items([
                (new Select('post_status'))
                    ->items(App::status()->post()->combo())
                    ->default(self::$post_status)
                    ->disabled(!self::$can_publish)
                    ->label(new Label(__('Letter status'), Label::OUTSIDE_LABEL_BEFORE)),
            ]),
            (new Note())
                ->class(['form-note', 'info'])
                ->text(__('A letter is published on the blog when it is sent.')),
            (new Para())->items([
                (new Select('post_lang'))
                    ->items(self::$lang_combo)
                    ->default(self::$post_lang)
                    ->translate(false)
                    ->label(new Label(__('Letter language'), Label::OUTSIDE_LABEL_BEFORE)),
            ]),
            (new Para())->items([
                (new Select('post_format'))
                    ->items(self::$available_formats)
                    ->default(self::$post_format)
                    ->label((new Label(__('Text formatting'), Label::OUTSIDE_LABEL_BEFORE))->id('label_format')),
            ]),
        ];
        if (self::$post_id > 0) {
            $sidebar[] = (new Para())->items([
                (new Input('post_url'))
                    ->class('maximal')
                    ->value(Html::escapeHTML(self::$post_url))
                    ->size(10)
                    ->maxlength(255)
                    ->translate(false)
                    ->label(new Label(__('Edit basename'), Label::OUTSIDE_TEXT_BEFORE)),
            ]);
        }

        echo (new Form('entry-form'))
            ->method('post')
            ->action(My::manageUrl(['part' => 'letter']))
            ->fields([
                (new Div('entry-wrapper'))
                    ->items([
                        (new Div('entry-content'))
                            ->items([
                                (new Div())
                                    ->class('constrained')
                                    ->items([
                                        (new Note())
                                            ->class('form-note')
                                            ->text(sprintf(__('Fields preceded by %s are mandatory.'), (new Span('*'))->class('required')->render())),
                                        (new Para())->items([
                                            (new Input('post_title'))
                                                ->value(Html::escapeHTML(self::$post_title))
                                                ->size(20)
                                                ->maxlength(255)
                                                ->required(true)
                                                ->class('maximal')
                                                ->lang(self::$post_lang)
                                                ->spellcheck(true)
                                                ->label((new Label((new Span('*'))->render() . __('Subject:'), Label::OUTSIDE_TEXT_BEFORE))->class(['required', 'bold'])),
                                        ]),
                                        (new Para())->class('area')->id('content-area')->items([
                                            (new Textarea('post_content'))
                                                ->value(Html::escapeHTML(self::$post_content))
                                                ->cols(50)
                                                ->rows(14)
                                                ->lang(self::$post_lang)
                                                ->spellcheck(true)
                                                ->label((new Label(__('Content:'), Label::OUTSIDE_TEXT_BEFORE))->class('bold')),
                                        ]),
                                        (new Div())
                                            ->class(['form-note', 'info'])
                                            ->items([
                                                (new Text('p', __('Keywords replaced in the letter:'))),
                                                (new Ul())->items([
                                                    (new Li())->text('<code>LISTPOSTS</code> ' . __('entries of the letter')),
                                                    (new Li())->text('<code>LINK_VISU_ONLINE</code> ' . __('link to read the letter on the blog')),
                                                    (new Li())->text('<code>USER_DELETE</code> ' . __('link to unsubscribe (added at the end of the letter if missing)')),
                                                ]),
                                            ]),
                                        self::postsFieldset(),
                                        (new Para())
                                            ->class(['border-top', 'form-buttons'])
                                            ->items([
                                                App::nonce()->formNonce(),
                                                ... My::hiddenFields(),
                                                ... $buttons,
                                            ]),
                                    ]),
                            ]),
                    ]),
                (new Div('entry-sidebar'))
                    ->role('complementary')
                    ->items([
                        (new Div())->class('sb-box')->items([
                            (new Text('h4', __('Options'))),
                            ... $sidebar,
                        ]),
                    ]),
            ])
            ->render();
    }

    /**
     * Get entries of the letter fieldset.
     */
    private static function postsFieldset(): Fieldset
    {
        $items = [];

        // Linked entries
        if (self::$post_id > 0 && self::$posts_ids !== []) {
            $rs = App::blog()->getPosts([
                'post_id'    => self::$posts_ids,
                'post_type'  => '',
                'no_content' => true,
                'order'      => 'post_dt DESC',
            ]);
            while ($rs->fetch()) {
                $label = Html::escapeHTML($rs->strField('post_title')) .
                    ' <span class="form-note">(' . Html::escapeHTML(Date::dt2str(__('%Y-%m-%d'), $rs->strField('post_dt'))) .
                    ($rs->intField('post_status') !== App::status()->post()::PUBLISHED ? ', ' . __('not published') : '') . ')</span>';
                $items[] = (new Para())->items([
                    (new Checkbox(['posts_keep[]', 'posts_keep_' . $rs->intField('post_id')], true))
                        ->value($rs->intField('post_id'))
                        ->label(new Label($label, Label::IL_FT)),
                ]);
            }
        }

        // Entries to add
        $options = [];
        $rs      = App::blog()->getPosts([
            'post_type'   => 'post',
            'post_status' => App::status()->post()::PUBLISHED,
            'no_content'  => true,
            'order'       => 'post_dt DESC',
            'limit'       => self::POSTS_LIMIT,
        ]);
        while ($rs->fetch()) {
            $id = $rs->intField('post_id');
            if (self::$post_id > 0 && in_array($id, self::$posts_ids, true)) {
                continue;
            }
            $options[] = (new Option(
                Date::dt2str(__('%Y-%m-%d'), $rs->strField('post_dt')) . ' - ' . Html::escapeHTML($rs->strField('post_title')),
                (string) $id
            ))->selected(self::$post_id === 0 && in_array($id, self::$posts_ids, true));
        }

        if ($options !== []) {
            $items[] = (new Para())->items([
                (new Select(['posts_add[]', 'posts_add']))
                    ->extra('multiple')
                    ->size(8)
                    ->class('maximal')
                    ->items($options)
                    ->label(new Label(self::$post_id > 0 ? __('Add entries:') : __('Entries of the letter:'), Label::OL_TF)),
            ]);
            $items[] = (new Note())
                ->class('form-note')
                ->text(self::$post_id > 0 ?
                    __('Use Ctrl or Shift keys to select several entries.') :
                    __('Entries published since the last sent letter are selected. Use Ctrl or Shift keys to change the selection.'));
        }

        if ($items === []) {
            $items[] = (new Note())
                ->class('info')
                ->text(__('No published entry.'));
        }

        return (new Fieldset('letter-posts'))
            ->legend(new Legend(__('Entries of the letter')))
            ->items($items);
    }

    /**
     * Render sending part.
     */
    private static function renderSend(): void
    {
        $user_tz = is_string($user_tz = App::auth()->getInfo('user_tz')) ? $user_tz : 'UTC';
        $sending = Letters::getSending(self::$post_id);
        $sent    = Letters::getSent(self::$post_id);
        $count   = Subscribers::count(My::STATE_ENABLED);
        $items   = [];

        if ($sent !== '') {
            $items[] = (new Note())
                ->class('info')
                ->text(sprintf(__('This letter has been sent on %s.'), Html::escapeHTML(Date::dt2str(__('%Y-%m-%d %H:%M'), $sent . ' UTC', $user_tz))));
        }

        if (!My::canSend()) {
            $items[] = (new Note())
                ->class('warning')
                ->text(__('You are not allowed to send letters.'));
        } elseif (!My::isActive()) {
            $items[] = (new Note())
                ->class('warning')
                ->text(__('Newsletters are disabled on this blog.'));
        } else {
            // Test
            $items[] = (new Form('letter-test'))
                ->method('post')
                ->action(My::manageUrl(['part' => 'letter']) . '#letter-send')
                ->fields([
                    (new Para())->items([
                        (new Email('test_email'))
                            ->size(30)
                            ->maxlength(255)
                            ->value(Html::escapeHTML(is_string($email = App::auth()->getInfo('user_email')) ? $email : ''))
                            ->label(new Label(__('Send a test to:'), Label::IL_TF)),
                        (new Submit(['test'], __('Send a test'))),
                        App::nonce()->formNonce(),
                        ... My::hiddenFields(['part' => 'letter', 'id' => (string) self::$post_id]),
                    ]),
                    (new Note())
                        ->class('form-note')
                        ->text(__('Save the letter before sending it. Links to unsubscribe do not work in tests.')),
                ]);

            // Subscribers
            if ($count === 0) {
                $items[] = (new Note())
                    ->class('info')
                    ->text(__('There is no enabled subscriber.'));
            } else {
                $buttons = [];
                if ($sending !== '') {
                    $items[] = (new Note())
                        ->class('warning')
                        ->text(sprintf(
                            __('Sending started on %s, %d subscribers are waiting.'),
                            Html::escapeHTML(Date::dt2str(__('%Y-%m-%d %H:%M'), $sending . ' UTC', $user_tz)),
                            Letters::countWaiting(self::$post_id)
                        ));
                    $buttons[] = (new Btn('newsletter-resume'))
                        ->text(__('Resume sending'))
                        ->class('newsletter-send')
                        ->extra('data-step="next"');
                    $buttons[] = (new Btn('newsletter-stop'))
                        ->text(__('Stop sending'))
                        ->class(['newsletter-send', 'delete'])
                        ->extra('data-step="stop"');
                } else {
                    $buttons[] = (new Btn('newsletter-start'))
                        ->text(sprintf(__('Send to one subscriber', 'Send to %d subscribers', $count), $count))
                        ->class('newsletter-send')
                        ->extra('data-step="start"');
                }

                $items[] = (new Para())
                    ->class('form-buttons')
                    ->items($buttons);
                $items[] = (new Para('newsletter-progress'))
                    ->extra('aria-live="polite"');
                $items[] = (new Note())
                    ->class('form-note')
                    ->text(__('Letters are sent by small groups: keep this page open until the end. An interrupted sending can be resumed.'));
            }
        }

        echo (new Fieldset('letter-send'))
            ->legend(new Legend(__('Send the letter')))
            ->items($items)
            ->render();
    }
}
