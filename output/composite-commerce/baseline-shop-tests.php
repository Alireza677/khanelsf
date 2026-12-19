<?php

// Load the pre-change query/parser/pricing classes for a baseline comparison, without editing the workspace.
require __DIR__.'/../../vendor/autoload.php';
foreach (['app/Services/ShopFilterParser.php', 'app/Services/ProductQueryService.php', 'app/Services/PackagePricingService.php'] as $path) {
    $source = shell_exec('git show HEAD:'.$path);
    if (! str_starts_with($source ?? '', '<?php')) {
        throw new RuntimeException('Cannot read baseline source.');
    }
    eval(substr($source, 5));
}
require __DIR__.'/../../vendor/phpunit/phpunit/phpunit';
