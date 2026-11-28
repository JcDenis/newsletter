# README

[![Release](https://img.shields.io/github/v/release/jcdenis/newsletter?color=lightblue)](https://github.com/JcDenis/newsletter/releases)
![Date](https://img.shields.io/github/release-date/jcdenis/newsletter?color=red)
[![Dotclear](https://img.shields.io/badge/dotclear-v2.40-137bbb.svg)](https://fr.dotclear.org/download)
[![License](https://img.shields.io/github/license/jcdenis/newsletter?color=white)](https://github.com/JcDenis/newsletter/blob/master/LICENSE)

## ABOUT

_newsletter_ is a plugin for the open-source web publishing software called [Dotclear](https://www.dotclear.org).

> Send newsletters to the subscribers of a blog.

Visitors subscribe from a public page or a widget and confirm their address by email.
Letters are written in the administration, with the entries of the blog to announce,
and sent to the subscribers. Sent letters can also be read on the blog.

## REQUIREMENTS

* Dotclear 2.40
* PHP 8.2+
* A working mail function on the server (PHP `mail()` or a Dotclear `_mail()` function)
* Dotclear admin permission to change the settings
* Dotclear content admin permission, or usage and "manage newsletters" permissions, to manage newsletters

## USAGE

First install _newsletter_, manualy from a zip package or from
Dotclear plugins repository. (See Dotclear's documentation to know how do this)

Then go to the menu _Newsletter_ of the group _Blog_:

* _Settings_: enable newsletters on the blog, set the sender of the mails and the content of the entries in letters,
* _Subscribers_: list, filter, export, add subscribers and change their state,
* _Letters_: write a letter with its entries, send a test, then send it to the enabled subscribers.

Letters are sent by small groups from the admin page: an interrupted sending can be resumed.
A letter is published on the blog when it is sent.

In the content of a letter, these keywords are replaced:

* `LISTPOSTS`: entries of the letter
* `LINK_VISU_ONLINE`: link to read the letter on the blog
* `USER_DELETE`: link to unsubscribe (always added at the end of the letter if missing)

Every letter has a link to unsubscribe, and the headers for one click unsubscription
from mail clients (RFC 8058).

Public pages:

* _newsletter_: subscription form, confirmation and unsubscription,
* _newsletters_: archive of the letters,
* _letter/..._: page of a letter.

Widgets: _Newsletter: subscription_ and _Newsletter: last letters_.

Template tags: `{{tpl:NewsletterForm}}`, `{{tpl:NewsletterMessage}}`, `{{tpl:NewsletterURL}}`,
`{{tpl:NewslettersURL}}`, `{{tpl:NewsletterLetterContent}}`.

Subscribers are backed up with the export and import of the blog (plugin _importExport_).

## UPGRADE FROM VERSION 3

Settings, subscribers and letters of version 3 are migrated on update.
Version 4 is a rewrite for Dotclear 2.40: automatic sendings (with the plugin dcCron or on publication of entries),
the captcha, the choice of HTML or text format and the suspension of an account by the subscriber are removed.
Links sent by version 3 (confirmation, unsubscription) are no longer valid: they did not protect the subscribers.

## LINKS

* [License](https://github.com/JcDenis/newsletter/blob/master/LICENSE)
* [Packages & details](https://github.com/JcDenis/newsletter/releases)
* [Sources & contributions](https://github.com/JcDenis/newsletter)
* [Issues & security](https://github.com/JcDenis/newsletter/issues)

## CONTRIBUTORS

* Benoit de Marne (author)
* Jean-Christian Denis (latest)
* Claude (AI assistant by Anthropic)

You are welcome to contribute to this code.
