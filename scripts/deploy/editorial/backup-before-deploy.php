<?php

use App\Console\Commands\InstallEditorialHomepage;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;

// Uses King's existing backup producer before copying any application source files.
$root = realpath($argv[1] ?? '');
if ($root !== '/var/www/shiften') {
    fwrite(STDERR, "Only /var/www/shiften is allowed.\n");
    exit(1);
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->isProduction() || rtrim((string) config('app.url'), '/') !== 'https://shiften.ir') {
    throw new RuntimeException('Production installation identity mismatch.');
}
if (! class_exists(InstallEditorialHomepage::class)) {
    require dirname(__DIR__).'/payload/app/Console/Commands/InstallEditorialHomepage.php';
}
$command = new InstallEditorialHomepage;
$command->setLaravel($app);
exit($command->run(new ArrayInput(['--expected-origin' => 'https://shiften.ir', '--backup' => true]), new ConsoleOutput));
