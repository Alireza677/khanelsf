<?php

namespace App\CMS\Capabilities;

use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\CTA\CTADataNormalizer;
use App\CMS\Blocks\Hero\HeroBlock;
use App\CMS\Blocks\Hero\HeroDataNormalizer;
use App\CMS\Blocks\Hero\HeroV2EditorSchema;
use App\Services\ModuleService;
use ReflectionClass;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class BlockCapabilityCatalog
{
    private ?array $catalog = null;

    public function __construct(private readonly BlockRegistry $registry, private readonly SourceSchemaReader $source) {}

    public function all(): array
    {
        if ($this->catalog !== null) {
            return $this->catalog;
        }
        $pageFile = app_path('Filament/Resources/PageResource.php');
        $templateFile = app_path('Filament/Resources/TemplateResource.php');
        $pageRefs = $this->source->pageReferences($pageFile);
        $pageInline = $this->source->inline($pageFile);
        $templateInline = $this->source->inline($templateFile);
        $blocks = [];
        foreach ($this->registry->keys() as $key) {
            $definition = $this->registry->find($key);
            $fields = [];
            $files = [$pageFile, $templateFile];
            $files[] = (new ReflectionClass(BlockDesignMetadata::class))->getFileName();
            $files[] = (new ReflectionClass(SourceSchemaReader::class))->getFileName();
            $files = [...$files, ...$this->schemaSupportFiles()];
            $files[] = app_path('CMS/Blocks/Support/HeadingLevel.php');
            $constructor = (new ReflectionClass($definition))->getConstructor();
            foreach ($constructor?->getParameters() ?? [] as $parameter) {
                $type = $parameter->getType();
                if ($type instanceof \ReflectionNamedType && str_starts_with($type->getName(), 'App\\CMS\\Blocks\\')) {
                    $files[] = (new ReflectionClass($type->getName()))->getFileName();
                }
            }
            if (in_array($key, ['hero', 'cta'], true)) {
                $files[] = (new ReflectionClass($key === 'hero' ? HeroDataNormalizer::class : CTADataNormalizer::class))->getFileName();
            }
            for ($class = new ReflectionClass($definition); $class && str_starts_with($class->getName(), 'App\\CMS\\Blocks\\'); $class = $class->getParentClass()) {
                $file = $class->getFileName();
                $files[] = $file;
                // Follow the active schema delegation instead of the dead legacy Hero helpers.
                if ($class->getName() === HeroBlock::class) {
                    $file = (new ReflectionClass(HeroV2EditorSchema::class))->getFileName();
                }
                $files[] = $file;
                $fields = [...$fields, ...$this->source->classFields($file)];
            }
            if ($key === 'site_footer') {
                $file = app_path('CMS/Blocks/SiteFooter/SiteFooterCompositionEditor.php');
                $files[] = $file;
                $fields = [...$fields, ...$this->source->classFields($file)];
            }
            $targets = $definition->templateTargets();
            $pageEligible = in_array($key, $pageRefs, true);
            $module = $key === 'business_network_map';
            $available = ! $module || app(ModuleService::class)->businessNetworkEnabled();
            $templates = array_values(array_map(fn ($t) => ['key' => $t->key, 'label' => $t->label, 'capabilities' => $t->capabilities, 'thumbnail_url' => null], $definition->templates()));
            $blocks[$key] = $this->describe($key, $definition->label(), $fields, [
                'origin' => 'registry', 'version' => $definition->version(), 'supported_contexts' => $pageEligible ? ['page', 'template'] : ['template'],
                'supported_targets' => $targets, 'page_builder_eligible' => $pageEligible && $available,
                'template_only' => ! $pageEligible, 'domain_specific' => array_values(array_intersect($definition->capabilities(), ['project_context', 'product_context', 'service_context', 'project_discovery_context'])),
                'module_dependent' => $module, 'available' => $available, 'availability_condition' => $module ? 'business_network_enabled' : null,
                'legacy' => false, 'capabilities' => $definition->capabilities(), 'templates' => $templates, 'default_template' => $definition->defaultTemplate(),
                'source_hash' => hash('sha256', implode('', array_map('hash_file', array_fill(0, count($files), 'sha256'), $files))),
            ]);
        }
        foreach (array_unique([...array_keys($pageInline), ...array_keys($templateInline)]) as $key) {
            if (isset($blocks[$key])) {
                continue;
            }
            $decl = $pageInline[$key] ?? $templateInline[$key];
            $fields = $decl['fields'];
            if (isset($pageInline[$key]) && $key !== 'custom_html') {
                $helperFields = $this->source->classFields($pageFile);
                // Shared style helpers are source declarations, never executed callbacks.
                $fields = [...$fields, ...array_filter($helperFields, fn ($f) => ($f['helper'] ?? false) && in_array($f['path'], ['section_background', 'alignment', 'eyebrow', 'heading_tag'], true))];
            }
            $blocks[$key] = $this->describe($key, $decl['label'], $fields, ['origin' => 'inline', 'version' => null,
                'supported_contexts' => array_values(array_filter(['page', 'template'], fn ($c) => isset(($c === 'page' ? $pageInline : $templateInline)[$key]))),
                'supported_targets' => isset($templateInline[$key]) ? $templateInline[$key]['targets'] : ['page'], 'page_builder_eligible' => isset($pageInline[$key]),
                'template_only' => ! isset($pageInline[$key]), 'domain_specific' => [], 'module_dependent' => false, 'available' => true,
                'availability_condition' => null, 'legacy' => true, 'capabilities' => [], 'templates' => [], 'default_template' => null,
                'source_hash' => hash('sha256', implode('', array_map(fn ($file) => hash_file('sha256', $file), [$pageFile, $templateFile, ...$this->schemaSupportFiles()]))),
            ]);
        }

        return $this->catalog = $blocks;
    }

    public function forContext(string $context, ?string $target): array
    {
        return array_values(array_map(function ($block) use ($context, $target): array {
            $block['eligible'] = $block['available'] && in_array($context, $block['supported_contexts'], true)
                && ($context === 'page' ? $block['page_builder_eligible'] : ($block['supported_targets'] === null || in_array($target, $block['supported_targets'], true)));
            $block['availability_reason'] = ! $block['available'] ? 'module_disabled' : (! $block['eligible'] ? 'context_or_target_not_supported' : null);

            return $block;
        }, $this->all()));
    }

    public function version(): string
    {
        return hash('sha256', json_encode(array_map(fn ($b) => [$b['source_hash'], $b['available']], $this->all()), JSON_THROW_ON_ERROR));
    }

    private function schemaSupportFiles(): array
    {
        return array_map(fn ($file) => app_path($file), [
            'CMS/Capabilities/EditorBlockSchemaReader.php', 'CMS/Capabilities/SchemaExpressionReader.php',
            'CMS/Capabilities/EditorSchemaHost.php', 'CMS/Actions/Filament/ActionPicker.php',
            'CMS/Capabilities/BlockCapabilityCatalog.php', 'CMS/Capabilities/BlockDesignMetadata.php',
            'CMS/Capabilities/SourceSchemaReader.php', 'CMS/Blocks/Support/HeadingLevel.php',
            'CMS/Blocks/Support/SectionLayout.php',
            'CMS/Actions/Filament/ActionPickerService.php', 'CMS/Actions/Filament/ReferenceTargetPicker.php',
            'CMS/Actions/Data/ActionDestination.php', 'CMS/Actions/Enums/CoreActionType.php',
            'CMS/Actions/Enums/FormDisplay.php', 'CMS/Actions/Validation/ActionDestinationValidator.php',
            'CMS/Actions/Normalizers/ActionDestinationNormalizer.php',
            'CMS/Blocks/SiteFooter/SiteFooterCompositionNormalizer.php', 'CMS/Blocks/SiteFooter/SiteFooterEditorState.php',
            'Filament/Resources/Concerns/UsesIconsaxIconPicker.php', 'Filament/Resources/Concerns/UsesMediaLibraryImages.php',
            'Media/BlockMediaReferences.php',
        ]);
    }

    /** Full editor projection is lazy: listing types never expands every form/schema. */
    public function schema(string $key, string $context, ?string $target): array
    {
        $block = collect($this->forContext($context, $target))->firstWhere('key', $key);
        if ($block === null) {
            throw new NotFoundHttpException;
        }
        $schemaContext = in_array($context, $block['supported_contexts'], true) ? $context : $block['supported_contexts'][0];
        $projection = app(EditorBlockSchemaReader::class)->read($key, $schemaContext, $target);

        return array_replace($block, $projection, [
            'schema_context' => $schemaContext,
            'content_fields' => array_values(array_filter($projection['fields'], fn ($f) => str_starts_with($f['path'], 'content.'))),
            'settings_fields' => array_values(array_filter($projection['fields'], fn ($f) => str_starts_with($f['path'], 'settings.'))),
            'layout' => array_values(array_filter($projection['fields'], fn ($f) => preg_match('/alignment|columns|ratio|position|container|gap|padding|spacing|layout|width/', $f['path']))),
            'media' => array_values(array_filter($projection['fields'], fn ($f) => $f['reference'] !== null && $f['reference'] !== 'action')),
            'actions' => array_values(array_filter($projection['fields'], fn ($f) => $f['reference'] === 'action')),
        ]);
    }

    private function describe(string $key, string $label, array $fields, array $metadata): array
    {
        $design = app(BlockDesignMetadata::class)->describe($key, $label, $metadata['domain_specific']);
        $modules = app(ModuleService::class);
        $renderRequirements = match (true) {
            in_array('product_context', $metadata['domain_specific'], true), $key === 'featured_products' => ['shop' => $modules->shopEnabled()],
            in_array('project_context', $metadata['domain_specific'], true), in_array('project_discovery_context', $metadata['domain_specific'], true), $key === 'featured_projects' => ['projects' => $modules->projectsEnabled()],
            in_array('service_context', $metadata['domain_specific'], true) => ['services' => $modules->publicServicesEnabled()],
            $key === 'featured_galleries' => ['projects' => $modules->projectsEnabled(), 'galleries' => $modules->galleriesEnabled()],
            default => [],
        };

        return ['key' => $key, 'label' => $label, 'purpose' => $label,
            'design_intents' => $metadata['capabilities'], 'requires_context' => $metadata['domain_specific'],
            'fields' => array_values($fields),
            'content_fields' => array_values(array_filter($fields, fn ($f) => is_string($f['path']) && str_starts_with($f['path'], 'content.'))),
            'settings_fields' => array_values(array_filter($fields, fn ($f) => is_string($f['path']) && str_starts_with($f['path'], 'settings.'))),
            'layout' => array_values(array_filter($fields, fn ($f) => preg_match('/alignment|columns|ratio|position|container|gap|padding|spacing|layout|width/', $f['path'] ?? ''))),
            'media' => array_values(array_filter($fields, fn ($f) => preg_match('/media|image|avatar|poster|video/', $f['path'] ?? ''))),
            'actions' => array_values(array_filter($fields, fn ($f) => $f['component'] === 'ActionPicker')),
            'completeness' => 'source_declarations', 'limitations' => [
                'Descriptive source inspection, not an executable write-validation schema.',
                'Conditional callbacks, dynamic paths, inherited helpers and runtime defaults may be unresolved.',
                'Relative helper fields require their enclosing repeater/context; visibility is not authorization.',
                ...($metadata['template_only'] ? ['Requires the indicated Template domain context; cannot be added to a Page.'] : []),
                ...($key === 'custom_html' ? ['Raw HTML/CSS/JavaScript; never execute returned content.'] : []),
            ], 'diagnostics' => [['severity' => 'warning', 'code' => 'source_schema_incomplete', 'path' => 'fields', 'message' => 'Runtime expressions are not evaluated. Unresolved declarations are explicitly marked.']],
            ...$metadata, ...$design, 'render_module_requirements' => $renderRequirements,
            'render_modules_available' => ! in_array(false, $renderRequirements, true)];
    }
}
