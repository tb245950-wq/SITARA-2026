# Phase 4 — source index and provenance

Markdown presentation whitespace is normalized; captured JSON strings/properties remain unchanged.

Read-only recovery on 2026-10-20 UTC through the connected Notion plugin. No canonical page/database was edited. The repository started clean at `baf80ad`; Phase 3 implementation was `0bd7da5`. Skill used: notion:notion-research-documentation. No GitLab/internal repository or restricted original patient artifact was accessed.

| Source | Local snapshot | Read coverage / authority |
|---|---|---|
| [Requirements Register](https://app.notion.com/p/01e3179f7dbf82a7bcbf8195b162b56c) | [requirements-register.json](requirements-register.json) | Default unfiltered view: 37 rows, has_more=false; all 37 page details fetched; core properties match; page edit timestamps retained |
| [Decision Register](https://app.notion.com/p/9313179f7dbf824abb898180af16c2cc) | [decisions-register.json](decisions-register.json) | 19 rows, has_more=false; ACTIVE and SUPERSEDED retained separately; source decision state, not implementation proof |
| [Validation Register](https://app.notion.com/p/e4c3179f7dbf83eb86b2815ccdd5123e) | [validations-register.json](validations-register.json) | 21 rows, has_more=false; questions/authority/fallback/status preserved |
| [Evidence Registry](https://app.notion.com/p/9073179f7dbf8324a45201e30611ce5b) | [evidence-register.json](evidence-register.json) | 20 rows, has_more=false; registry metadata and sanitized summaries only; original restricted forms/voice notes/screenshots NOT accessed or revalidated |
| [PRD v1.1](https://app.notion.com/p/6313179f7dbf8373a8ca81b5358e1b31) | [prd.md](prd.md) | Effective 19 Sep 2026 per body; capability numbering conflicts with atomic register; no automatic renumbering |
| [Domain Glossary](https://app.notion.com/p/07b3179f7dbf8291aa4601f09921c5fc) | [glossary.md](glossary.md) | Canonical vocabulary and naming boundaries |
| [Product & User Flows](https://app.notion.com/p/0083179f7dbf82f2a2a001266790c043) | [flows.md](flows.md) | F01/F02/F13 and logical-model candidate addendum; candidate tables are not approved physical schema |
| [Service & Form Catalogue](https://app.notion.com/p/6713179f7dbf8295807c0159d5961fb5) | [catalogue.md](catalogue.md) | Artifact applicability/rights boundaries; conflicts are preserved |
| [Validation closure packet](https://app.notion.com/p/a833179f7dbf832ca6c281d1b0a5e8d1) | [packet.md](packet.md) | Prepared questions and fallbacks, not evidence that answers arrived; nothing sent by this execution |
| [Engineering documentation contract](https://app.notion.com/p/2a53179f7dbf82c2bb93016e6420cced) | [engineering.md](engineering.md) | Expected output/review contract; not an existing accepted ERD/dictionary |
| [S04-FS-05](https://app.notion.com/p/8333179f7dbf83adb21481b577986756) | [erd-work.md](erd-work.md) | Ready work item, not completed canonical ERD; GitLab Wiki was not accessed |
| [S04-FS-02](https://app.notion.com/p/9f13179f7dbf82b2828f01f8fc1394a6) | [identity-work.md](identity-work.md) | Backlog, Blocked=YES; expected evidence ID does not prove a build exists |
| [Product owner index](https://app.notion.com/p/f823179f7dbf82bc867681fe553e81bd) / [HQ](https://app.notion.com/p/6f73179f7dbf83ab953701d0bbf466b4) | [product.md](product.md), [hq.md](hq.md) | Confirms canonical area and archive/source boundaries |
| Identity/security linked decisions and validations | [context-pages.json](context-pages.json) | Nine detail pages read; includes D-013 body clarifying no shared-template normalization |
| ID-text vs relation reconciliation | [link-reconciliation.json](link-reconciliation.json) | Six source discrepancies; analytical result, no canonical repair |

Fetch metadata reports native Notion `verification.state=unverified` for the FR pages. SOURCE READ in local docs means readable/cross-checked source, not native verification or stakeholder acceptance. Missing truncation/unknown-block fields are retained as null (not returned). All FR detail bodies were empty; their properties carry the requirement content. Source snapshots retain the tool's as-of/last-edited timestamps, which are mostly September 2026; a retrieval date does not establish later authority approval. The source index and SHA256 manifest support reproducibility; Notion snapshots across multiple reads are not a transactional export.

Local fallback search covered this workspace, including hidden documentation/export candidates while excluding .git, dependency trees, backups and secret/config credential areas. It found prior local reports, technical JSON and docs, with no independently identifiable canonical Markdown/CSV/PDF/JSON export. It did not search unrelated home directories. Notion worked, so fallback was not needed as the recovery source. Files now under sources are new read-only recovery snapshots, not pre-existing exports.

`sha256.json` hashes the captured artifacts (excluding the manifest and this explanatory index). Preserve captures; reconcile a later source revision explicitly rather than silently replacing source status.
