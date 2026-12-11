<?php
namespace App\Command;

use Cake\Console\Arguments;
use Cake\Console\Command;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Log\Log;
use Psy\Shell as PsyShell;

/**
 * Interactive PsySH console for the application.
 */
class ConsoleCommand extends Command
{
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser->setDescription(
            'Start an interactive PsySH console for the application.'
        );
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        if (!class_exists(PsyShell::class)) {
            $io->err('<error>Unable to load Psy\\Shell.</error>');
            $io->err('Make sure you have installed psysh as a dependency.');

            return static::CODE_ERROR;
        }

        $io->out('You can exit with <info>`CTRL-C`</info> or <info>`exit`</info>');
        $io->out('');

        Log::drop('debug');
        Log::drop('error');
        restore_error_handler();
        restore_exception_handler();

        (new PsyShell())->run();

        return static::CODE_SUCCESS;
    }
}
