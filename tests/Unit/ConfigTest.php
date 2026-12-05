<?php

declare(strict_types=1);

namespace Quant\Test\Unit;

use PHPUnit\Framework\TestCase;
use Pig\CodingAgent\Extensions\Events\SessionStartEvent;
use Pig\CodingAgent\Extensions\ExtensionApi;
use Pig\CodingAgent\Extensions\ExtensionRunner;
use Pig\CodingAgent\Extensions\LoadedExtension;
use Pig\CodingAgent\Settings;
use PigQuant\Config;
use PigQuant\Extension;

final class ConfigTest extends TestCase
{
    public function testSessionStartUsesDefaultsWithoutWritingHostSettings(): void
    {
        $directory = sys_get_temp_dir() . '/pig-quant-config-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700, true);
        $path = $directory . '/settings.json';
        file_put_contents($path, '{"theme":"dark"}');
        $settings = Settings::load($directory, $directory, projectTrusted: false);
        ExtensionApi::useSettings($settings);
        try {
            $api = new ExtensionApi($directory, 'quant.php');
            Extension::register($api);
            $runner = new ExtensionRunner([new LoadedExtension('quant.php', 'quant.php', 'quant', $api)]);
            $runner->emit(new SessionStartEvent());
            self::assertSame(Config::DEFAULTS, Config::load($api->getSettings()));
            self::assertSame('{"theme":"dark"}', file_get_contents($path));
            self::assertNull($settings->get('quant'));
            $settings->set('quant.orderQuote', 12.5);
            self::assertSame(12.5, Config::load($api->getSettings())['orderQuote']);
            self::assertFalse(Config::load($api->getSettings())['autostart']);
        } finally {
            ExtensionApi::useSettings(null);
            ExtensionApi::forgetWebPanels();
            unlink($path);
            rmdir($directory);
        }
    }
}
