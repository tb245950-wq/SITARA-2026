<?php

namespace Tests\Unit;

use App\ClinicalForms\FormProvenanceVerifier;
use PHPUnit\Framework\TestCase;

final class FormProvenanceVerifierTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/sitara-provenance-'.bin2hex(random_bytes(8));
        mkdir($this->root, 0700, true);
        mkdir($this->root.'/sources', 0700);
        mkdir($this->root.'/schemas', 0700);
        file_put_contents($this->root.'/sources/form.pdf', 'synthetic source bytes');
        file_put_contents($this->root.'/schemas/form.json', '{"synthetic":true}');
    }

    protected function tearDown(): void
    {
        foreach (['/sources/form.pdf', '/schemas/form.json'] as $file) {
            if (is_file($this->root.$file)) {
                unlink($this->root.$file);
            }
        }
        foreach (['/sources', '/schemas'] as $directory) {
            if (is_dir($this->root.$directory)) {
                rmdir($this->root.$directory);
            }
        }
        if (is_dir($this->root)) {
            rmdir($this->root);
        }
    }

    public function test_matching_source_and_schema_checksums_have_no_integrity_issues(): void
    {
        $entry = [
            'source_reference' => 'sources/form.pdf',
            'source_sha256' => hash_file('sha256', $this->root.'/sources/form.pdf'),
            'draft_schema_reference' => 'schemas/form.json',
            'draft_schema_sha256' => hash_file('sha256', $this->root.'/schemas/form.json'),
        ];

        self::assertSame([], (new FormProvenanceVerifier)->issues($entry, $this->root));
    }

    public function test_changed_source_or_schema_bytes_are_reported(): void
    {
        $entry = [
            'source_reference' => 'sources/form.pdf',
            'source_sha256' => str_repeat('a', 64),
            'draft_schema_reference' => 'schemas/form.json',
            'draft_schema_sha256' => str_repeat('b', 64),
        ];

        self::assertSame(['source_sha256_mismatch', 'draft_schema_sha256_mismatch'],
            (new FormProvenanceVerifier)->issues($entry, $this->root));
    }

    public function test_missing_files_invalid_hashes_and_path_traversal_are_rejected(): void
    {
        $entry = [
            'source_reference' => '../outside.pdf',
            'source_sha256' => str_repeat('a', 64),
            'draft_schema_reference' => 'schemas/missing.json',
            'draft_schema_sha256' => 'not-a-sha256',
        ];

        self::assertSame([
            'source_reference_path_invalid',
            'draft_schema_reference_metadata_invalid',
        ], (new FormProvenanceVerifier)->issues($entry, $this->root));
    }

    public function test_symlink_cannot_escape_the_repository_root(): void
    {
        $outside = sys_get_temp_dir().'/sitara-outside-'.bin2hex(random_bytes(8));
        file_put_contents($outside, 'synthetic outside bytes');
        symlink($outside, $this->root.'/sources/outside.pdf');
        $entry = [
            'source_reference' => 'sources/outside.pdf',
            'source_sha256' => hash_file('sha256', $outside),
            'draft_schema_reference' => 'schemas/form.json',
            'draft_schema_sha256' => hash_file('sha256', $this->root.'/schemas/form.json'),
        ];

        try {
            self::assertSame(['source_reference_path_outside_repository'],
                (new FormProvenanceVerifier)->issues($entry, $this->root));
        } finally {
            unlink($this->root.'/sources/outside.pdf');
            unlink($outside);
        }
    }
}
