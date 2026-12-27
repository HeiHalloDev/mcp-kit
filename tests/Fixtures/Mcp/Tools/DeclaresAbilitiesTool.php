<?php

declare(strict_types=1);

namespace HeiHallo\McpKit\Tests\Fixtures\Mcp\Tools;

use HeiHallo\McpKit\Tools\StaffTool;

/**
 * As a tool in a package is: its ability's prefix is the app's, so the source
 * holds no ability the reference could find.
 */
class DeclaresAbilitiesTool extends StaffTool
{
    /**
     * @return list<string>
     */
    public static function abilities(): array
    {
        $prefix = 'acme';

        return [$prefix.':things:write', $prefix.':things:read', $prefix.':things:read'];
    }
}
