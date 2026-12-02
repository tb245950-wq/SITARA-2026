<?php

namespace App\ClinicalForms;

use App\Models\ClinicalDocumentTemplate;
use Illuminate\Database\Eloquent\Collection;

/** Read-only access to server-owned templates; proposals never leak as active templates. */
final class FormTemplateService
{
    /** @return list<array<string, mixed>> */
    public function active(): array
    {
        return array_values(array_filter(
            FormRegistry::all(),
            fn (array $entry): bool => FormRegistry::isActivatable($entry),
        ));
    }

    /** @return array<string, mixed>|null */
    public function findActive(string $code): ?array
    {
        $entry = FormRegistry::find($code);

        return $entry !== null && FormRegistry::isActivatable($entry) ? $entry : null;
    }

    /** @return Collection<int, ClinicalDocumentTemplate> */
    public function published(): Collection
    {
        return ClinicalDocumentTemplate::query()
            ->published()
            ->with('activeVersion')
            ->orderBy('code')
            ->get();
    }

    public function findPublished(string $code): ?ClinicalDocumentTemplate
    {
        return ClinicalDocumentTemplate::query()
            ->published()
            ->with('activeVersion')
            ->where('code', $code)
            ->first();
    }
}
