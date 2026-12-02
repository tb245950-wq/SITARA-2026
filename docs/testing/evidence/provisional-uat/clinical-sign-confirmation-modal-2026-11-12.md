# Clinical UAT sign confirmation modal

- Replaced the native browser confirmation with an in-app, responsive confirmation dialog matching the supplied session-sign design reference.
- The dialog names the action, explains that the content is locked, warns that a correction creates a new revision while retaining the prior version, and explicitly says the flow is not a professional or legal signature.
- A required review acknowledgement keeps “Sign sekarang” disabled until checked. Cancel, close, Escape and outside-click dismiss without submitting.
- Local dialog behavior focuses the dialog and traps Tab/Shift+Tab among enabled visible controls.
- Playwright: therapist draft/revision/restore/sign/amend/resign journey passes (1/1). It verifies the disabled state, Escape dismissal, acknowledgement, sign success, and focus containment. Axe serious/critical checks and horizontal-overflow checks pass at 1280px and 390px.
- Frontend TypeScript check and production build pass.
- The full 20/20 Playwright run predates this modal change; this focused journey was run on the changed source.
