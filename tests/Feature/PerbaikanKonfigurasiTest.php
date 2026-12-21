<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * BUG-14: konfigurasi PHPUnit default harus eksplisit dan tidak bergantung
 * pada isi .env mesin penguji.
 */
class PerbaikanKonfigurasiTest extends TestCase
{
    public function test_bug_14_phpunit_default_memakai_sqlite_in_memory_tanpa_entri_ganda(): void
    {
        $xml = simplexml_load_file(base_path('phpunit.xml'));

        $this->assertNotFalse($xml);

        $env = [];
        $server = [];

        foreach ($xml->php->env as $variable) {
            $env[(string) $variable['name']][] = (string) $variable['value'];
        }

        foreach ($xml->php->server as $variable) {
            $server[(string) $variable['name']][] = (string) $variable['value'];
        }

        $this->assertSame(['sqlite'], $env['DB_CONNECTION'] ?? []);
        $this->assertSame([':memory:'], $env['DB_DATABASE'] ?? []);
        $this->assertSame([''], $env['DB_URL'] ?? []);
        $this->assertSame(['sqlite'], $server['DB_CONNECTION'] ?? []);
        $this->assertSame([':memory:'], $server['DB_DATABASE'] ?? []);
        $this->assertSame([''], $server['DB_URL'] ?? []);
    }
}
