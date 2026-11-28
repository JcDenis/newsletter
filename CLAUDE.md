# newsletter

Notes for AI assistants working on the Dotclear plugin newsletter.

**Read first** the shared conventions of the author's Dotclear modules:
https://raw.githubusercontent.com/JcDenis/gh2da/master/CONVENTIONS.md
(if a web tool refuses the address, use `curl -s` on it from the shell).
The rules below take precedence for this module.

## Module

Send newsletters to the subscribers of a blog: public subscription with confirmation by email,
letters written in the admin with entries of the blog, sending by small batches, archive of letters.

Admin page (letters, subscribers, settings). Public side: URL handlers, widgets, template tags.
Fork of the plugin of Benoit de Marne (version 3.9.7, Dotclear 2.7), rewritten in version 4.

Required Dotclear and PHP versions: see `_define.php`.

## Structure

* `src/My.php`: constants (post type, table, metas, states), permissions (`canManage()`, `canSend()`, `canConfigure()`), settings helpers.
* `src/Subscribers.php`: table `newsletter` (one line per blog and address, id unique for all blogs, token in field `regcode`).
* `src/Letters.php`: letters are entries of type `newsletter`; linked entries (`newsletter_post`) and sending dates
  (`newsletter_sending`, `newsletter_sent`, UTC) are metadata of the letter.
* `src/Render.php`: letter content (keywords `LISTPOSTS`, `LINK_VISU_ONLINE`, `USER_DELETE`, `USER_SUSPEND`), mail document, HTML to text.
* `src/Mailer.php`: multipart mails (text and HTML), letters with `List-Unsubscribe` headers, system mails.
* `src/BackendRest.php`: REST `newsletterSend` (steps start, next, stop), called by `js/backend.js`.
* `src/Manage.php` (letters list and router), `ManageLetter.php`, `ManageSubscribers.php`, `ManageSubscriber.php` (add), `ManageSettings.php`.
* `src/Listing*`, `src/Filter*`, `src/Actions*`: lists, filters and actions of letters and subscribers.
* `src/FrontendUrl.php`: URL handlers `newsletter`, `newsletter_letter`, `newsletter_preview`, `newsletters`.
* `src/FrontendTemplate.php`, `src/Widgets.php`, `default-templates/{mustek,dotty,glaz}/`.
* `src/BackendBehaviors.php`: favorite, lists columns and sort, import/export of subscribers.
* `src/Install.php`: table and settings. No migration: install is refused while version 3 is installed (`My::isOldVersion()`), it must be uninstalled first.

## Pitfalls

* Made for small newsletters (warning in README): keep sending simple, no queue or external service.
* While version 3 is installed, every context but `MODULE`, `INSTALL` and `UNINSTALL` is refused (`My::checkCustomContext()`), and `Install` throws outside its `try` so the core keeps the old version.
* Public messages never tell if an address is subscribed. Mails from public forms are limited to one per address every 10 minutes (`requestdt`).
* Unsubscription links: GET asks to confirm (mail scanners follow links), POST unsubscribes (form or RFC 8058 one click).
* Do not lock the table to compute ids: `LOCK TABLES` breaks imports and foreign keys checks with MySQL.
* Subscribers actions use prefixed keys (`s<id>`): numeric keys of `Actions::$entries` are integers for PHPStan.
* Do not load the core `js/_post.js` on the letter page: it needs a date field.
* Dates of the table and metas are in UTC; display them with the user time zone.
* Keywords in the raw content of a letter: never output `post_content_xhtml` in public templates, use `NewsletterLetterContent`.

## Testing

* Local functional test: send mails to a file with `sendmail_path` (see the local test script of gh2da),
  then check subscription, confirmation, unsubscription (GET and POST), sending of a letter, test mail, actions, export.
* CI browses the extra pages listed in `.github/dotclear-test.txt`.

## Design

Read `CONCEPTION.md` (in French) before changing the design, the data model or the permissions, and update it with the change.
