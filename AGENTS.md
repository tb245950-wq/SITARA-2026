SITARA — Codex Execution & Authorization PolicyStanding Authorization
The project owner authorizes Codex to perform routine development operations within the SITARA repository without repeatedly requesting interactive approval.
Authorized operations include:
Reading and inspecting repository files.
Creating and editing files within the authorized task scope.
Creating technical documentation.
Running linters, formatters, and automated tests.
Inspecting Git status, diffs, and commit history.
Running non-destructive local development commands.
Validating configuration and documentation.
Creating temporary files needed for testing.
Execution Rules
Do not interrupt routine authorized work with repeated approval questions.
Complete the assigned task autonomously within its defined scope.
Report actions and results after completion.
If an operation is blocked by the Codex execution environment, report the restriction instead of bypassing the security mechanism.
Do not use sudo, chmod 777, privilege escalation, or security-control removal to suppress permission errors.
Preserve existing Linux permissions, application RBAC, and database access controls.
Never assume authorization to access clinical production data.
Never expose secrets or credentials.
Task-Specific Boundaries
For TASK 005, authorization is limited to:
Read-only infrastructure inspection.
Security remediation planning.
Documentation creation.
Non-destructive validation.
TASK 005 does NOT authorize:
Deployment.
Service restart.
Firewall changes.
Secret rotation.
Docker networking changes.
Production database modifications.
Destructive Git operations.
If a required action exceeds TASK 005, document it as a proposed change for a later task.
Approval Behavior
Proceed automatically with operations already authorized by the current task.
Do not request unnecessary confirmation for each file or command.
Only stop when:
A mandatory security restriction prevents execution.
The task requires access not granted by the execution environment.
The operation exceeds the approved task scope.
There is a credible risk of destructive or irreversible impact.
Do not bypass mandatory platform approval controls.
Final Reporting
Provide a concise summary of:
Actions completed.
Files changed.
Tests and validations performed.
Blocked operations.
Security risks.
Next recommended task.
