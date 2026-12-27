<?php

declare(strict_types=1);

use HeiHallo\McpKit\Docs\ToolReference;
use HeiHallo\McpKit\Tests\Fixtures\Mcp\Tools\DeclaresAbilitiesTool;
use HeiHallo\McpKit\Tests\Fixtures\Mcp\Tools\UpdateThingTool;

beforeEach(function () {
    @unlink(config('mcp-kit.docs.path'));
});

afterEach(function () {
    @unlink(config('mcp-kit.docs.path'));
});

test('the reference lists every tool with server, domain, ability and type', function () {
    $reference = app(ToolReference::class);
    $tools = $reference->tools();

    expect(array_column($tools, 'name'))->toBe(['admin_only', 'attach_file', 'list_things', 'log_event', 'update_thing', 'monthly_numbers'])
        ->and($tools[2]['server'])->toBe('acme')
        ->and($tools[2]['domain'])->toBe('General')
        ->and($tools[2]['ability'])->toBe('acme:things:read')
        ->and($tools[2]['writes'])->toBeFalse()
        ->and($tools[4]['annotations'])->toBe(['IsIdempotent'])
        ->and($reference->abilitiesFor(UpdateThingTool::class))->toBe(['acme:things:write'])
        ->and($reference->inventory())->toBe(['acme' => ['admin_only', 'attach_file', 'list_things', 'log_event', 'update_thing'], 'reports' => ['monthly_numbers']]);
});

test('a tool that declares its abilities is asked instead of its source being read', function () {
    expect(app(ToolReference::class)->abilitiesFor(DeclaresAbilitiesTool::class))
        ->toBe(['acme:things:read', 'acme:things:write']);
});

test('mcp:docs writes between the markers, keeps prose and --check fails when stale', function () {
    $path = config('mcp-kit.docs.path');

    $this->artisan('mcp:docs')->expectsOutputToContain('Missing')->assertFailed();

    file_put_contents($path, "---\nnav_title: Tools\n---\n\n# Tools\n\nProse stays.\n\n<!-- generated:tools:start -->\nold\n<!-- generated:tools:end -->\n");

    $this->artisan('mcp:docs', ['--check' => true])->expectsOutputToContain('out of date')->assertFailed();
    $this->artisan('mcp:docs')->expectsOutputToContain('Regenerated 6 tools')->assertSuccessful();

    $document = (string) file_get_contents($path);

    expect($document)->toStartWith("---\nnav_title: Tools")
        ->toContain('Prose stays.')
        ->toContain('6 tools across 2 servers. 2 read, 4 write.')
        ->toContain('| `list_things` | acme | General | `acme:things:read` | Read |')
        ->toContain('| `update_thing` | acme | `acme:things:write` | IsIdempotent | Rename a thing. |')
        ->toContain('except those behind `acme:events:write`')
        ->not->toContain("\nold\n");

    $this->artisan('mcp:docs', ['--check' => true])->expectsOutputToContain('up to date')->assertSuccessful();
});

test('an abilities block is rendered when the document has its markers', function () {
    $path = config('mcp-kit.docs.path');
    file_put_contents($path, "# Tools\n\n<!-- generated:abilities:start -->\n<!-- generated:abilities:end -->\n\n<!-- generated:tools:start -->\n<!-- generated:tools:end -->\n");

    $this->artisan('mcp:docs')->assertSuccessful();

    expect((string) file_get_contents($path))
        ->toContain('| `acme:things:read` | acme | things | Search and view things |')
        ->toContain('| `acme:*` | acme | any user |')
        ->toContain('| `acme:admin` | admin | Change what other people may do |')
        ->toContain('| `old:things:read` | `acme:things:read` |');
});
