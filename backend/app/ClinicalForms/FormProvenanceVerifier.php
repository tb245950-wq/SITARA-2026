<?php

namespace App\ClinicalForms;

/**
 * Verifies that source and schema files still match registry provenance.
 * This is an integrity check only; it does not establish clinical approval.
 */
final class FormProvenanceVerifier
{
    /** @param array<string, mixed> $entry
     * @return list<string>
     */
    public function issues(array $entry, string $repositoryRoot): array
    {
        $root = realpath($repositoryRoot);
        if ($root === false || ! is_dir($root)) {
            return ['repository_root_unavailable'];
        }

        $issues = [];
        foreach ([
            'source_reference' => 'source_sha256',
            'draft_schema_reference' => 'draft_schema_sha256',
        ] as $referenceKey => $hashKey) {
            $reference = $entry[$referenceKey] ?? null;
            $expectedHash = $entry[$hashKey] ?? null;

            if (! is_string($reference) || trim($reference) === '' || ! is_string($expectedHash)
                || ! preg_match('/^[a-f0-9]{64}$/', $expectedHash)) {
                $issues[] = $referenceKey.'_metadata_invalid';

                continue;
            }

            $normalized = str_replace('\\', '/', $reference);
            if (str_starts_with($normalized, '/') || preg_match('/^[a-zA-Z]:\//', $normalized)
                || in_array('..', explode('/', $normalized), true)) {
                $issues[] = $referenceKey.'_path_invalid';

                continue;
            }

            $path = realpath($root.DIRECTORY_SEPARATOR.$normalized);
            if ($path === false || ! is_file($path)) {
                $issues[] = $referenceKey.'_file_unavailable';

                continue;
            }

            if (! str_starts_with($path, $root.DIRECTORY_SEPARATOR)) {
                $issues[] = $referenceKey.'_path_outside_repository';

                continue;
            }

            $actualHash = hash_file('sha256', $path);
            if (! is_string($actualHash) || ! hash_equals($expectedHash, $actualHash)) {
                $issues[] = $hashKey.'_mismatch';
            }
        }

        return $issues;
    }
}
