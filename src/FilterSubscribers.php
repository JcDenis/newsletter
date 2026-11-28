<?php

declare(strict_types=1);

namespace Dotclear\Plugin\newsletter;

use ArrayObject;
use Dotclear\App;
use Dotclear\Core\Backend\Filter\Filters;
use Dotclear\Core\Backend\Filter\FiltersLibrary;
use Dotclear\Helper\Stack\Filter;

/**
 * @brief       newsletter subscribers list filters.
 * @ingroup     newsletter
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class FilterSubscribers extends Filters
{
    public function __construct()
    {
        parent::__construct(My::id() . '_subscribers');

        $filters = new ArrayObject([
            FiltersLibrary::getPageFilter(),
            FiltersLibrary::getSearchFilter(),
            $this->getStateFilter(),
        ]);

        # --BEHAVIOR-- adminNewsletterSubscribersFilter -- ArrayObject
        App::behavior()->callBehavior('adminNewsletterSubscribersFilter', $filters);

        $this->add($filters->getArrayCopy());
    }

    public function getStateFilter(): Filter
    {
        return (new Filter('state'))
            ->param('state')
            ->title(__('State:'))
            ->options(array_merge(['-' => ''], My::statesCombo()))
            ->prime(true);
    }
}
