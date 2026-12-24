<?php

namespace App\Data\Admin;

/**
 * The validated input of a role write (ARCHITECTURE.md §7): its name and the
 * permissions ticked in the grouped picker.
 */
final readonly class RoleData
{
    /**
     * @param  list<string>  $permissions
     */
    public function __construct(
        public string $name,
        public array $permissions = [],
    ) {}
}
