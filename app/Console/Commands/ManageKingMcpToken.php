<?php

namespace App\Console\Commands;

use App\Mcp\Security\McpTokenService;
use App\Mcp\Tools\ToolCatalog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ManageKingMcpToken extends Command
{
    protected $signature = 'king:mcp-token {operation : issue, revoke, rotate, disable-remote or resume-remote}
        {--user=} {--issuer=} {--mode=local} {--name=client} {--scope=*} {--tool=*}
        {--minutes=60} {--id=} {--grants-file=} {--secret-file=}';

    protected $description = 'Manage installation-bound MCP credentials with explicit scopes as a trusted server operator';

    public function handle(McpTokenService $tokens): int
    {
        $createdFile = null;
        try {
            $operation = $this->argument('operation');
            $issuerId = $this->option('issuer') ?: (app()->environment(['local', 'testing']) ? $this->option('user') : null);
            if (! $issuerId || ! ctype_digit((string) $issuerId) || ! ($issuer = User::find((int) $issuerId))) {
                throw new \RuntimeException('Missing issuer.');
            }
            if ($operation === 'disable-remote') {
                $tokens->disableRemote($issuer);
                $this->info('Remote disabled; existing remote credentials revoked.');

                return self::SUCCESS;
            }
            if ($operation === 'resume-remote') {
                $tokens->resumeRemote($issuer);
                $this->info('Emergency marker removed; revoked credentials remain invalid.');

                return self::SUCCESS;
            }
            if ($operation === 'revoke') {
                $tokens->revoke($this->positiveId('id'), $issuer);
                $this->info('Revocation processed for this installation.');

                return self::SUCCESS;
            }
            if (! in_array($operation, ['issue', 'rotate'], true) || ! ctype_digit((string) $this->option('minutes'))) {
                throw new \RuntimeException('Invalid operation.');
            }
            $file = $this->option('secret-file');
            if (($this->option('mode') === 'remote' || ! app()->environment(['local', 'testing'])) && ! $file) {
                throw new \RuntimeException('Remote credentials require a secure output file.');
            }
            $delivery = function () use ($tokens, $issuer, $operation, $file, &$createdFile) {
                if ($operation === 'rotate') {
                    [$token, $secret] = $tokens->rotate($this->positiveId('id'), $issuer, (int) $this->option('minutes'));
                    if ($token->audience !== null && ! $file) {
                        throw new \RuntimeException('Remote credentials require a secure output file.');
                    }
                } else {
                    $scopes = $this->option('scope');
                    $tools = $this->option('tool') ?: array_values(array_filter(ToolCatalog::names(), fn ($name) => in_array(ToolCatalog::contracts()[$name][0], $scopes, true) && ToolCatalog::enabled($name)));
                    $grants = null;
                    if ($path = $this->option('grants-file')) {
                        if (! is_file($path) || filesize($path) > 32768) {
                            throw new \RuntimeException('Invalid grants file.');
                        }
                        $grants = json_decode(file_get_contents($path), true, 16, JSON_THROW_ON_ERROR);
                        if (! is_array($grants)) {
                            throw new \RuntimeException('Invalid grants file.');
                        }
                    }
                    [$token, $secret] = $tokens->issue(User::findOrFail($this->positiveId('user')), (string) $this->option('name'),
                        $scopes, $tools, (int) $this->option('minutes'), $grants, $issuer, (string) $this->option('mode'));
                }
                if ($file) {
                    $parent = realpath(dirname($file));
                    $project = str_replace('\\', '/', realpath(base_path()));
                    $normalized = $parent === false ? '' : str_replace('\\', '/', $parent);
                    if (! $parent || ! preg_match('~\A(?:/|[A-Za-z]:[\\\\/])~', $file)
                        || str_starts_with(strtolower($normalized.'/'), strtolower($project.'/')) || is_link($file)) {
                        throw new \RuntimeException('Invalid output location.');
                    }
                    $mask = umask(0077);
                    try {
                        $handle = @fopen($file, 'x');
                    } finally {
                        umask($mask);
                    }
                    if ($handle === false) {
                        throw new \RuntimeException('Output file must not exist.');
                    }
                    $createdFile = $file;
                    try {
                        if (! chmod($file, 0600) || fwrite($handle, $secret."\n") !== strlen($secret) + 1 || ! fflush($handle)) {
                            throw new \RuntimeException('Secure delivery failed.');
                        }
                    } finally {
                        fclose($handle);
                    }
                } else {
                    // Preserve one-time LOCAL development delivery; remote always uses a file.
                    $this->line($secret);
                }

                return $token;
            };
            $token = $tokens->manage(fn () => DB::transaction($delivery));
            $this->info('Credential ID: '.$token->id.'. Secret delivered once; never paste it into chat or reports.');

            return self::SUCCESS;
        } catch (Throwable) {
            if ($createdFile !== null) {
                @unlink($createdFile);
            }
            $this->error('MCP credential operation denied or unavailable. Check issuer, deployment policy, grants, lifetime and secure output file.');

            return self::FAILURE;
        }
    }

    private function positiveId(string $option): int
    {
        $id = (string) $this->option($option);
        if (! ctype_digit($id) || (int) $id < 1) {
            throw new \RuntimeException('Invalid identifier.');
        }

        return (int) $id;
    }
}
