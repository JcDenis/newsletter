# README

[![Release](https://img.shields.io/github/v/release/jcdenis/newsletter?color=lightblue)](https://github.com/JcDenis/newsletter/releases)
![Date](https://img.shields.io/github/release-date/jcdenis/newsletter?color=red)
[![Dotclear](https://img.shields.io/badge/dotclear-v2.40-137bbb.svg)](https://fr.dotclear.org/download)
[![Repository](https://img.shields.io/badge/repository-official-9ac123.svg)](https://dotclear.org/plugin/detail/newsletter)
[![License](https://img.shields.io/github/license/jcdenis/newsletter?color=white)](https://github.com/JcDenis/newsletter/blob/master/LICENSE)

## ABOUT

_newsletter_ is a plugin for the open-source web publishing software called [Dotclear](https://www.dotclear.org).

> Send newsletters to the subscribers of a blog.

Visitors subscribe from a public page or a widget and confirm their address by email.
Letters are written in the administration with the entries to announce, then sent to the subscribers.
Sent letters can also be read on the blog.

A [user guide in French](https://github.com/JcDenis/newsletter/blob/master/docs/fr/utilisation.md) is available.

## WARNING

This plugin is made for small newsletters: a few hundred subscribers at most.
Letters are sent by the mail function of the web server, in small groups from the admin page,
which must stay open during the sending. Mails sent this way may be limited by the hosting provider
or considered as spam. For a large newsletter with many subscribers, use a dedicated service
or software made for that (mailing list manager, emailing service).

## REQUIREMENTS

* Dotclear 2.40
* PHP 8.2+
* A working mail function on the server (PHP `mail()` or a Dotclear `_mail()` function)
* Dotclear admin permissions to set up plugin
* Dotclear content admin permissions, or usage and "manage newsletters" permissions, to manage newsletters

## USAGE

First install _newsletter_, manualy from a zip package or from
Dotclear plugins repository. (See Dotclear's documentation to know how do this)

Version 4 is a rewrite without migration: if version 3 is installed,
uninstall it with its data (plugin _Uninstaller_) before installing version 4.

Go to ''Blog'' => ''Newsletter'' => ''Settings'' to enable newsletters on the blog,
then manage subscribers and letters from the same page.
Widgets ''Newsletter: subscription'' and ''Newsletter: last letters'' are available.

## LINKS

* [User guide (in French)](https://github.com/JcDenis/newsletter/blob/master/docs/fr/utilisation.md)
* [License](https://github.com/JcDenis/newsletter/blob/master/LICENSE)
* [Packages & details](https://github.com/JcDenis/newsletter/releases) (or on [Repository](https://dotclear.org/plugin/detail/newsletter))
* [Sources & contributions](https://github.com/JcDenis/newsletter)
* [Issues & security](https://github.com/JcDenis/newsletter/issues)
* [Discuss & help](http://forum.dotclear.org/viewtopic.php?id=47581)

## CONTRIBUTORS

* Benoit de Marne (author)
* Pierre Van Glabeke
* Jean-Christian Denis (latest)
* Claude (AI assistant by Anthropic)

You are welcome to contribute to this code.
