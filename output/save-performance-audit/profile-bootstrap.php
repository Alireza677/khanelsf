<?php

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Finally_;
use PhpParser\Node\Stmt\TryCatch;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;

// Diagnostic only: instruments in-memory class definitions; never edits application/vendor files.
require dirname(__DIR__, 2).'/vendor/autoload.php';

final class SaveAuditProfile
{
    public static bool $active = false;

    public static array $stack = [];

    public static array $metrics = [];

    public static array $queries = [];

    public static array $events = [];

    public static ?WeakMap $clones = null;
    public static int $cloneCount = 0;
    public static array $memoryStages = [];

    public static function trackClone(object $component): void
    {
        if (! self::$active) return;
        self::$clones ??= new WeakMap;
        self::$clones[$component] = true;
        self::$cloneCount++;
    }

    public static function memoryStage(string $stage): void
    {
        if (getenv('AUDIT_MEMORY') !== '1') return;
        self::$memoryStages[$stage] = ['usage_bytes'=>memory_get_usage(false), 'allocated_bytes'=>memory_get_usage(true), 'live_observed_clones'=>self::$clones === null ? 0 : count(self::$clones), 'clones_created'=>self::$cloneCount, 'gc'=>gc_status()];
    }

    public static function begin(string $key): void
    {
        if (! self::$active) {
            return;
        }
        if (str_ends_with($key, 'HandleComponents::render')) self::memoryStage('before_render');
        self::$stack[] = [$key, hrtime(true), 0];
    }

    public static function end(): void
    {
        if (! self::$active) {
            return;
        }
        [$key, $start, $child] = array_pop(self::$stack);
        if (str_ends_with($key, 'HandleComponents::render')) self::memoryStage('after_render');
        $ns = hrtime(true) - $start;
        $row = self::$metrics[$key] ?? ['count' => 0, 'inclusive_ms' => 0, 'self_ms' => 0, 'outermost_ms' => 0];
        $row['count']++;
        $row['inclusive_ms'] += $ns / 1e6;
        $row['self_ms'] += ($ns - $child) / 1e6;
        if (! in_array($key, array_column(self::$stack, 0), true)) {
            $row['outermost_ms'] += $ns / 1e6;
        }
        self::$metrics[$key] = $row;
        if (self::$stack) {
            self::$stack[array_key_last(self::$stack)][2] += $ns;
        }
    }

    public static function reset(): void
    {
        self::$stack = self::$metrics = self::$queries = self::$events = [];
        self::$clones = new WeakMap;
        self::$cloneCount = 0;
        self::$memoryStages = [];
        self::$active = true;
        self::memoryStage('before_request');
    }
}

if (getenv('AUDIT_INSTRUMENT') !== '0') {
    $loader = new class extends NodeVisitorAbstract
    {
        public array $methods = [];

        public string $class = '';

        public function leaveNode(Node $node)
        {
            if (! $node instanceof ClassMethod || $node->stmts === null || ! in_array($node->name->toString(), $this->methods, true)) {
                return null;
            }
            $parser = (new ParserFactory)->createForHostVersion();
            // Reproduce the original uncached read path in this process only.
            if (getenv('AUDIT_CACHE_MODE') === 'before' && $this->class === 'App\\Filament\\Forms\\Components\\BlockBuilder' && $node->name->toString() === 'getChildComponents') {
                $node->stmts = $parser->parse('<?php return parent::getChildComponents();');
            }
            if (getenv('AUDIT_CACHE_MODE') === 'before' && $this->class === 'App\\Filament\\Forms\\Components\\BlockBuilder' && $node->name->toString() === 'getBlock') {
                $node->stmts = $parser->parse('<?php return parent::getBlock($name);');
            }
            if (getenv('AUDIT_PHASE') === 'phase2' && in_array(getenv('AUDIT_STAGE'), ['phase1', '2a'], true)) {
                if ($this->class === 'App\\Filament\\Forms\\BlockEditorForm' && $node->name->toString() === 'hasDehydratedComponent') {
                    $node->stmts = $parser->parse('<?php return parent::hasDehydratedComponent($statePath);');
                }
                if ($this->class === 'App\\Filament\\Forms\\Components\\BlockBuilder' && $node->name->toString() === 'hasBlock') {
                    $node->stmts = $parser->parse('<?php return parent::hasBlock($name);');
                }
            }
            if (getenv('AUDIT_MEMORY') === '1' && $this->class === 'Filament\\Forms\\Components\\Concerns\\Cloneable' && $node->name->toString() === 'getClone') {
                $statements = [];
                foreach ($node->stmts as $statement) {
                    if ($statement instanceof \PhpParser\Node\Stmt\Return_) {
                        $statements = [...$statements, ...$parser->parse('<?php \SaveAuditProfile::trackClone($clone);')];
                    }
                    $statements[] = $statement;
                }
                $node->stmts = $statements;
            }
            $begin = $parser->parse('<?php \\SaveAuditProfile::begin('.var_export($this->class.'::'.$node->name, true).');');
            $end = $parser->parse('<?php \\SaveAuditProfile::end();');
            $node->stmts = [...$begin, new TryCatch($node->stmts, [], new Finally_($end))];

            return $node;
        }
    };
    spl_autoload_register(function (string $class) use ($loader): void {
        $root = dirname(__DIR__, 2);
        $methods = [];
        $file = null;
        if (str_starts_with($class, 'App\\')) {
            $file = $root.'/app/'.str_replace('\\', '/', substr($class, 4)).'.php';
            if (str_contains($class, 'DataNormalizer') || str_ends_with($class, 'Block')) {
                $methods = ['normalize', 'filamentBlock'];
            }
            $map = [
                'App\\Filament\\Resources\\TemplateResource' => ['blockDefinitions'],
                'App\\Filament\\Forms\\Components\\BlockBuilder' => ['getChildComponents', 'getBlock', 'getChildComponentContainers', 'hasBlock'],
                'App\\Filament\\Forms\\BlockEditorForm' => ['dehydrateState', 'hasDehydratedComponent'],
                'App\\Filament\\Forms\\Components\\BlockSchemaPrototype' => ['getClone', 'copy'],
                'App\\CMS\\Blocks\\BlockRegistry' => ['find', 'normalizers', 'filamentBlocks', 'templateKeys', 'filterForTemplate'],
                'App\\CMS\\Blocks\\BlockEditorSaveManager' => ['prepare'],
                'App\\CMS\\Blocks\\BlockEditorHydrator' => ['hydrateV2'],
                'App\\CMS\\Templates\\TemplatePublicationValidator' => ['validate'],
                'App\\CMS\\Application\\Pages\\PagePersistence' => ['update', 'updateTemplate'],
                'App\\Models\\Concerns\\GuardsBlockMediaReferences' => ['save'],
                'App\\Services\\Revisions\\RevisionService' => ['recordTemplateSave', 'recordPageSave'],
                'App\\Services\\EditorHistory\\SessionHistory' => ['capture'],
                'App\\CMS\\Blocks\\Hero\\HeroMediaResolver' => ['resolveSourceId'],
                'App\\CMS\\Actions\\Filament\\ActionPickerService' => ['validationMessage', 'dehydrate', 'referenceIsAvailable', 'selectedOptionLabel'],
                'App\\CMS\\Actions\\Validation\\ActionDestinationValidator' => ['validate'],
                'App\\Models\\Media' => ['reusableImage', 'isReusableImage'],
                'App\\Filament\\Resources\\Concerns\\UsesMediaLibraryImages' => ['mediaLibraryImageItems', 'mediaLibraryVideoItems', 'syncMediaLibraryFeaturedImage'],
                'App\\Filament\\Resources\\PageResource' => ['syncFeaturedImage'],
            ];
            $methods = $map[$class] ?? $methods;
        } else {
            $map = [
                'Filament\\Forms\\Components\\Builder' => ['getBlocks', 'getChildComponentContainers'],
                'Filament\\Forms\\Concerns\\HasState' => ['getState', 'callBeforeStateDehydrated', 'dehydrateState', 'mutateDehydratedState', 'hasDehydratedComponent'],
                'Filament\\Forms\\Concerns\\BelongsToModel' => ['saveRelationships', 'loadStateFromRelationships'],
                'Filament\\Forms\\Concerns\\CanBeValidated' => ['validate'],
                'Filament\\Resources\\Pages\\EditRecord' => ['save', 'rememberData'],
                'Livewire\\Mechanisms\\HandleComponents\\HandleComponents' => ['update', 'fromSnapshot', 'updateProperties', 'callMethods', 'render', 'snapshot', 'hydrateProperties', 'dehydrateProperties'],
            ];
            $paths = [
                'Filament\\Forms\\' => 'vendor/filament/forms/src/',
                'Filament\\Resources\\' => 'vendor/filament/filament/src/Resources/',
                'Livewire\\' => 'vendor/livewire/livewire/src/',
            ];
            $methods = $map[$class] ?? [];
            if (getenv('AUDIT_MEMORY') === '1' && $class === 'Filament\\Forms\\Components\\Concerns\\Cloneable') $methods = ['getClone'];
            foreach ($paths as $prefix => $path) {
                if (str_starts_with($class, $prefix)) {
                    $file = $root.'/'.$path.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
                }
            }
        }
        if (getenv('AUDIT_PHASE') === 'phase2' && getenv('AUDIT_STAGE') === 'phase1' && in_array($class, ['App\\Filament\\Forms\\Components\\BlockBuilder', 'App\\Filament\\Forms\\Components\\BlockSchemaPrototype'], true)) {
            $file = __DIR__.'/phase2/baseline/'.basename($file);
        }
        if (! $methods || ! $file || ! is_file($file)) {
            return;
        }
        $loader->class = $class;
        $loader->methods = $methods;
        $source = str_replace(['__DIR__', '__FILE__'], [var_export(dirname($file), true), var_export($file, true)], file_get_contents($file));
        $nodes = (new ParserFactory)->createForHostVersion()->parse($source);
        $traverser = new NodeTraverser($loader);
        $code = (new Standard)->prettyPrintFile($traverser->traverse($nodes));
        eval(substr($code, 5));
    }, true, true);
}
