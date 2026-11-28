<?php
/**
 * @file
 * @brief       The plugin newsletter definition
 * @ingroup     newsletter
 *
 * @defgroup    newsletter Plugin newsletter.
 *
 * Send newsletters to the subscribers of a blog.
 *
 * @author      Benoit de Marne (author)
 * @author      Pierre Van Glabeke
 * @author      Jean-Christian Denis (latest)
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
declare(strict_types=1);

if (!isset($this) || !is_object($this) || !method_exists($this, 'registerModule') || !isset($this->id) || !is_string($this->id)) {
    return;
}

$this->registerModule(
    'Newsletter',
    'Send newsletters to the subscribers of a blog',
    'Benoit de Marne, Pierre Van Glabeke and Contributors',
    '4.0.0',
    [
        'requires'    => [['core', '2.40']],
        'permissions' => 'My',
        'type'        => 'plugin',
        'support'     => 'https://github.com/JcDenis/' . $this->id . '/issues',
        'details'     => 'https://github.com/JcDenis/' . $this->id . '/',
        'repository'  => 'https://raw.githubusercontent.com/JcDenis/' . $this->id . '/master/dcstore.xml',
        'date'        => '2026-11-28T20:00:00+00:00',
    ]
);
