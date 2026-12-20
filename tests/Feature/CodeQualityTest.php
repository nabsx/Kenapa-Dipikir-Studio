<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Pemeriksaan statis pada kode dan view: UI tidak boleh punya tombol yang tidak terhubung,
 * tabel harus bisa digulir di layar kecil, dan keluaran tidak boleh tanpa escape.
 * Tidak memerlukan database.
 */
class CodeQualityTest extends TestCase
{
    /** @return list<string> */
    private function bladeFiles(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));

        foreach ($iterator as $file) {
            if (str_ends_with((string) $file, '.blade.php')) {
                $files[] = (string) $file;
            }
        }

        return $files;
    }

    public function test_every_wire_action_points_to_a_real_public_method(): void
    {
        $inherited = ['nextPage', 'previousPage', 'gotoPage', 'setPage', 'resetPage'];
        $checked = 0;

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path('Livewire')));

        foreach ($iterator as $file) {
            if (! str_ends_with((string) $file, '.php')) {
                continue;
            }

            $class = 'App\\Livewire\\'.str_replace(['/', '\\'], '\\', substr((string) $file, strlen(app_path('Livewire')) + 1, -4));

            if (! is_subclass_of($class, \Livewire\Component::class)) {
                continue;
            }

            if (! preg_match_all("/view\('([\w.\-]+)'/", file_get_contents((string) $file), $views)) {
                continue;
            }

            $blade = '';
            $queue = $views[1];

            while ($name = array_shift($queue)) {
                $text = file_get_contents(resource_path('views/'.str_replace('.', '/', $name).'.blade.php'));
                $blade .= $text;

                if (preg_match_all("/@include\('([\w.\-]+)'/", $text, $includes)) {
                    array_push($queue, ...$includes[1]);
                }
            }

            preg_match_all('/wire:(?:click|submit|change|blur|keydown\.\w+|keyup\.\w+|sort)(?:\.\w+)*="\s*([^"]+)"/', $blade, $calls);

            foreach (array_unique($calls[1]) as $call) {
                if (! preg_match('/^(\$?\w+)/', trim($call), $m) || $m[1][0] === '$') {
                    continue;
                }

                $checked++;
                $this->assertTrue(
                    in_array($m[1], $inherited, true) || method_exists($class, $m[1]),
                    "{$class} dipanggil dari view dengan '{$m[1]}' tetapi method itu tidak ada",
                );
            }
        }

        $this->assertGreaterThan(50, $checked, 'pemeriksaan tidak menemukan pemanggilan; pola perlu diperbarui');
    }

    public function test_tables_scroll_on_small_screens(): void
    {
        foreach ($this->bladeFiles() as $file) {
            $source = file_get_contents($file);
            $tables = substr_count($source, '<table');

            if ($tables > 0) {
                $this->assertGreaterThanOrEqual($tables, substr_count($source, 'overflow-x-auto'), basename($file).' punya tabel tanpa overflow-x-auto');
            }
        }
    }

    public function test_layouts_declare_viewport_and_use_responsive_classes(): void
    {
        foreach (['layouts/app.blade.php', 'components/guest-layout.blade.php'] as $layout) {
            $this->assertStringContainsString('name="viewport"', file_get_contents(resource_path('views/'.$layout)));
        }

        $app = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString('lg:flex', $app);
        $this->assertStringContainsString('lg:hidden', $app, 'menu mobile harus ada');
    }

    public function test_output_is_escaped_and_buttons_are_explicit(): void
    {
        foreach ($this->bladeFiles() as $file) {
            $source = file_get_contents($file);
            $name = str_replace(resource_path('views/'), '', $file);

            // Satu-satunya pengecualian: daftar SVG tetap milik komponen ikon.
            if ($name !== 'components/icon.blade.php') {
                $this->assertStringNotContainsString('{!!', $source, "{$name} mencetak tanpa escape");
            }

            preg_match_all('/<button\b[^>]*>/', $source, $buttons);

            foreach ($buttons[0] as $tag) {
                $this->assertStringContainsString('type=', $tag, "{$name} punya <button> tanpa type: {$tag}");
            }

            preg_match_all('/<a\b[^>]*target="_blank"[^>]*>/', $source, $links);

            foreach ($links[0] as $tag) {
                $this->assertStringContainsString('noopener', $tag, "{$name} membuka tab baru tanpa rel=noopener");
            }
        }
    }

    public function test_brand_colors_are_defined(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        foreach (['#142B46', '#FFB547', '#F5EBDD', '#45B8A5'] as $hex) {
            $this->assertStringContainsStringIgnoringCase($hex, $css, "warna {$hex} tidak ada di app.css");
        }
    }
}
