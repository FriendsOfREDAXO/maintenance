<?php

namespace FriendsOfREDAXO\Maintenance;

/**
 * Locks and plans are stored by domain name, this moves them along when a domain is renamed.
 *
 * @internal
 */
final class DomainNames
{
    /**
     * @template T
     * @param array<int, string> $old Names by domain id, as known before
     * @param array<int, string> $new Current names by domain id
     * @param array<string, T> $values Values by domain name
     * @return array<string, T>
     */
    public static function move(array $old, array $new, array $values): array
    {
        $renamed = array_diff_assoc(array_intersect_key($old, $new), $new);

        // Remove all old and new names first, so that swapped names do not overwrite each other
        // and a renamed domain does not inherit the values of a deleted one
        $result = array_diff_key($values, array_flip($renamed), array_flip(array_intersect_key($new, $renamed)));
        foreach ($renamed as $id => $name) {
            if (isset($values[$name])) {
                $result[$new[$id]] = $values[$name];
            }
        }

        return $result;
    }
}
