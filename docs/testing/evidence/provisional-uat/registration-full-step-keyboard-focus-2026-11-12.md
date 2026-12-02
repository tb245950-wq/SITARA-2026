# Full public registration keyboard focus audit — 12 November 2026

The exploratory UAT Playwright suite now tests real Tab traversal through each child and adult registration wizard step, through each review screen, and the visible focus indicator for every reachable control in those areas.

Coverage includes child identity, guardian, service needs and review; adult identity, service needs and review. The test handles Chromium's internal date-input Tab stops and groups radio inputs according to browser keyboard navigation. It caught and fixed the hidden file input taking an invisible Tab stop: the custom upload button remains keyboard reachable, while the hidden picker now has `tabindex="-1"`; a browser assertion verifies Tab continues to the visible navigation button.

- Focused Playwright test after the fix: passed **1/1**.
- Full isolated exploratory Playwright suite: passed **20/20 in 3.6 minutes**.
- Vitest: **48/48**.
- TypeScript and production build: pass.
- The wider review of focus order on remaining screens/dialogs is still open; this evidence covers public registration only.
