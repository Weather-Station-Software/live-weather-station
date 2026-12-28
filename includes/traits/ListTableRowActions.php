<?php

namespace WeatherStation\UI\ListTable;

/**
 * The links of a row, for the list tables which show them in several columns.
 *
 * @since 4.0.0
 */
trait RowActions {

    /**
     * Get the links of a row, without the button which unfolds the row on a phone.
     *
     * WordPress adds this button after the links and in the primary column: a row had up to four of them.
     *
     * @param array $actions The links.
     * @param bool $always_visible Optional. Whether the links are always visible.
     * @return string The links, ready to print.
     * @since 4.0.0
     */
    protected function row_actions($actions, $always_visible = false) {
        return (string)preg_replace('/<button[^>]*\btoggle-row\b.*?<\/button>/s', '', parent::row_actions($actions, $always_visible));
    }
}
