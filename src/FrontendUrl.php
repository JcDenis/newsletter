<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Exception;

/**
 * @brief       newsletter frontend URL handlers.
 * @ingroup     newsletter
 *
 * Subscription page: newsletter
 * - GET: form, POST: subscription or request of a link to unsubscribe
 * - confirm/<id>/<token>: confirm a subscription
 * - unsubscribe/<id>/<token>: GET asks to confirm, POST unsubscribes (also RFC 8058 one click)
 * - <letter url>: letter (old links of version 3)
 *
 * Messages are neutral: they never tell if an address is subscribed or not.
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class FrontendUrl
{
    /**
     * Message to display.
     */
    public static string $message = '';

    /**
     * The message is an error.
     */
    public static bool $error = false;

    /**
     * Address typed in the form.
     */
    public static string $email = '';

    /**
     * URL of the form to confirm unsubscription, if any.
     */
    public static string $unsubscribe = '';

    /**
     * Show the subscription form.
     */
    public static bool $form = true;

    /**
     * Subscription page.
     */
    public static function subscription(?string $args): void
    {
        if (!My::isActive()) {
            App::url()::p404();
        }

        $args = trim((string) $args, '/');

        if ($args === '') {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                self::submit();
            }
        } elseif (preg_match('#^(confirm|unsubscribe)/(\d+)/([0-9a-f]{40})$#', $args, $m)) {
            $subscriber = Subscribers::getByToken((int) $m[2], $m[3]);
            if (!$subscriber instanceof MetaRecord) {
                self::setMessage(__('This link is not valid, or it has already been used.'), true);
            } elseif ($m[1] === 'confirm') {
                self::confirm($subscriber);
            } else {
                self::unsubscribe($subscriber, Render::subscriptionUrl($args));
            }
        } else {
            // Letters of version 3 were under this URL
            self::letter($args);

            return;
        }

        App::url()::serveDocument('newsletter.html', 'text/html', false, false);
    }

    /**
     * Letter page.
     */
    public static function letter(?string $args): void
    {
        $args = (string) $args;
        if ($args === '' || !App::frontend()->context()->__get('preview') && !My::isActive()) {
            App::url()::p404();
        }

        $letters = Letters::getLetters([
            'post_url' => $args,
            'sql'      => 'AND post_password IS NULL ',
        ]);
        if ($letters->isEmpty()) {
            App::url()::p404();
        }

        App::frontend()->context()->__set('posts', $letters);
        App::url()::serveDocument('newsletter-letter.html');
    }

    /**
     * Letter page preview.
     */
    public static function preview(?string $args): void
    {
        if (!preg_match('#^(.+?)/([0-9a-z]{40})/(.+?)$#', (string) $args, $m)) {
            // The specified Preview URL is malformed.
            App::url()::p404();
        }

        if (!App::auth()->checkUser($m[1], null, $m[2])) {
            // The user has no access to the letter.
            App::url()::p404();
        }

        App::frontend()->context()->__set('preview', true);
        if (App::config()->adminUrl() !== '') {
            App::frontend()->context()->__set('xframeoption', App::config()->adminUrl());
        }

        self::letter($m[3]);
    }

    /**
     * Letters archive page.
     */
    public static function letters(?string $args): void
    {
        if (!My::isActive()) {
            App::url()::p404();
        }

        $args = (string) $args;
        if ($args !== '') {
            $page = App::url()::getPageNumber($args);
            if ($page === false || $args !== '') {
                App::url()::p404();
            }
            App::frontend()->setPageNumber($page);
        }

        $limit = max(1, My::settings()->getInt('public_limit', false));
        App::frontend()->context()->__set('nb_entry_per_page', $limit);
        App::frontend()->context()->__set('nb_entry_first_page', $limit);

        App::url()::serveDocument('newsletter-letters.html');
    }

    /**
     * Set the message to display.
     */
    private static function setMessage(string $message, bool $error = false): void
    {
        self::$message = $message;
        self::$error   = $error;
    }

    /**
     * Process the subscription form.
     */
    private static function submit(): void
    {
        $email        = is_string($_POST['nl_email'] ?? null) ? $_POST['nl_email'] : '';
        $action       = is_string($_POST['nl_action'] ?? null) && $_POST['nl_action'] === 'unsubscribe' ? 'unsubscribe' : 'subscribe';
        self::$email  = mb_substr(trim($email), 0, 255);

        // Honeypot field filled by robots: pretend that everything is fine
        if (!empty($_POST['nl_website'])) {
            self::$form = false;
            self::setMessage(__('Thank you, your request has been recorded.'));

            return;
        }

        $email = Subscribers::cleanEmail($email);
        if ($email === '') {
            self::setMessage(__('Please enter a valid email address.'), true);

            return;
        }

        try {
            if ($action === 'unsubscribe') {
                $rs = Subscribers::getByEmail($email);
                if (!$rs->isEmpty() && Subscribers::canRequest($rs)) {
                    Mailer::sendUnsubscribe($rs);
                    Subscribers::setRequested($rs->intField('subscriber_id'));
                }
                self::setMessage(__('If this address is subscribed, you will receive an email with a link to unsubscribe.'));
            } else {
                self::subscribe($email);
            }
            self::$form  = false;
            self::$email = '';
        } catch (Exception) {
            self::setMessage(__('Sorry, an error occurred. Please try again later.'), true);
        }
    }

    /**
     * Subscribe an address.
     */
    private static function subscribe(string $email): void
    {
        $auto = My::settings()->getBool('auto_confirm', false);
        $rs   = Subscribers::getByEmail($email);

        if ($rs->isEmpty()) {
            $id = Subscribers::add($email, $auto ? My::STATE_ENABLED : My::STATE_PENDING);
            $rs = Subscribers::get($id);
            $rs->fetch();
        } elseif ($rs->strField('state') === My::STATE_DISABLED) {
            // Old unsubscription: subscribe again
            $cur = Subscribers::openCursor();
            $cur->setStrField('state', $auto ? My::STATE_ENABLED : My::STATE_PENDING);
            $cur->setStrField('regcode', Subscribers::newToken());
            Subscribers::update([$rs->intField('subscriber_id')], $cur);
            $rs = Subscribers::get($rs->intField('subscriber_id'));
            $rs->fetch();
        }

        $state = $rs->strField('state');
        if (Subscribers::canRequest($rs)) {
            if ($state === My::STATE_PENDING) {
                Mailer::sendConfirm($rs);
                Subscribers::setRequested($rs->intField('subscriber_id'));
            } elseif ($state === My::STATE_ENABLED && $auto && $rs->strField('lastsent') === '' && $rs->strField('requestdt') === '') {
                Mailer::sendWelcome($rs);
                Subscribers::setRequested($rs->intField('subscriber_id'));
            }
        }

        self::setMessage($auto ?
            __('Thank you, your subscription has been recorded.') :
            __('Thank you. If this address is not already subscribed, you will receive an email to confirm your subscription.'));
    }

    /**
     * Confirm a subscription.
     */
    private static function confirm(MetaRecord $subscriber): void
    {
        self::$form = false;
        $state      = $subscriber->strField('state');

        if ($state === My::STATE_ENABLED) {
            self::setMessage(__('Your subscription is already confirmed.'));

            return;
        }
        if ($state !== My::STATE_PENDING) {
            self::setMessage(__('This link is not valid, or it has already been used.'), true);

            return;
        }

        Subscribers::setState([$subscriber->intField('subscriber_id')], My::STATE_ENABLED);
        self::setMessage(__('Thank you, your subscription is confirmed.'));

        try {
            Mailer::sendWelcome($subscriber);
        } catch (Exception) {
            // not important
        }
    }

    /**
     * Unsubscribe.
     *
     * @param   MetaRecord  $subscriber     The subscriber
     * @param   string      $url            The URL of the form to confirm
     */
    private static function unsubscribe(MetaRecord $subscriber, string $url): void
    {
        self::$form = false;

        // GET (link followed, or opened by a mail scanner): ask to confirm
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            self::$unsubscribe = $url;
            self::setMessage(sprintf(__('Do you want to unsubscribe the address %s from this newsletter?'), $subscriber->strField('email')));

            return;
        }

        // POST from the form, or one click unsubscription from a mail client (RFC 8058)
        Subscribers::delete([$subscriber->intField('subscriber_id')]);
        self::setMessage(__('You have been unsubscribed. You will not receive this newsletter anymore.'));
    }
}
