<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use ArrayObject;
use Dotclear\App;
use Dotclear\Core\Backend\Filter\Filters;
use Dotclear\Core\Backend\Filter\FiltersLibrary;
use Dotclear\Helper\Stack\Filter;
use Exception;

/**
 * @brief       newsletter letters list filters.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class FilterLetters extends Filters
{
    public function __construct()
    {
        parent::__construct(My::id());

        $filters = new ArrayObject(array_filter([
            FiltersLibrary::getPageFilter(),
            FiltersLibrary::getSearchFilter(),
            $this->getUserFilter(),
            App::status()->post()->filter(),
        ]));

        # --BEHAVIOR-- adminNewsletterLettersFilter -- ArrayObject
        App::behavior()->callBehavior('adminNewsletterLettersFilter', $filters);

        $this->add($filters->getArrayCopy());
    }

    public function getUserFilter(): ?Filter
    {
        try {
            $users = App::blog()->getPostsUsers(My::POST_TYPE);
            if ($users->isEmpty()) {
                return null;
            }
        } catch (Exception $e) {
            App::error()->add($e->getMessage());

            return null;
        }

        $combo = App::backend()->combos()->getUsersCombo($users);
        App::lexical()->lexicalKeySort($combo, App::lexical()::ADMIN_LOCALE);

        return (new Filter('user_id'))
            ->param()
            ->title(__('Author:'))
            ->options(array_merge(['-' => ''], $combo))
            ->prime(true);
    }
}
