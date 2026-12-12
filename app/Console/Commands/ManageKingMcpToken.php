<?php

namespace App\Console\Commands;

use App\Mcp\Security\McpTokenService;
use App\Mcp\Tools\ReadTool;
use App\Models\User;
use Illuminate\Console\Command;

final class ManageKingMcpToken extends Command
{
    protected $signature = 'king:mcp-token {operation : issue or revoke} {--user=} {--name=local-client} {--scope=*} {--tool=*} {--minutes=60} {--id=}';

    protected $description = 'Issue or revoke an installation-bound development-only MCP credential';

    public function handle(McpTokenService $tokens): int
    {
        if (! app()->environment(['local', 'testing']) || ! config('king-mcp.enabled')) {
            $this->error('MCP credentials are available only in explicitly enabled local/testing installations.');

            return self::FAILURE;
        }
        if ($this->argument('operation') === 'revoke') {
            $ok = $tokens->revoke((int) $this->option('id'));
            $this->info($ok ? 'Revoked.' : 'No active credential found.');

            return $ok ? self::SUCCESS : self::FAILURE;
        }
        if ($this->argument('operation') !== 'issue' || ! $this->option('user') || $this->option('scope') === []) {
            $this->error('Provide operation issue, --user and explicit --scope values.');

            return self::FAILURE;
        }
        $tools = $this->option('tool') ?: array_values(array_filter(ReadTool::names(), fn ($name) => in_array(ReadTool::CONTRACTS[$name][0], $this->option('scope'), true)));
        [$token, $secret] = $tokens->issue(User::findOrFail((int) $this->option('user')), $this->option('name'), $this->option('scope'), $tools, (int) $this->option('minutes'));
        $this->info('Credential ID: '.$token->id.'; secret shown once. Keep it in the client process environment, never config/source/logs.');
        $this->line($secret);

        return self::SUCCESS;
    }
}
