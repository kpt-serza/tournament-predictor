# Manual acceptance checks (fresh local database only)

1. Start Compose and create an administrator as described in README. Confirm the login form and styles load.
2. Register a player with a valid invite and a strong password. Invalid invite, duplicate nickname, malformed nickname and mismatched passwords must fail.
3. Sign in, log out, and verify an old password fails after changing the password. Old sessions should be invalidated after a password change.
4. As administrator, create a future match. As a normal player, enter a prediction before the cutoff. A second submission must fail; a different user must not see the prediction before the cutoff.
5. After kickoff, new predictions must fail and the administrator can enter a result. Compare points with the rules; a normal player cannot update scores or create matches/teams.
6. Create a team of one to three unassigned players. Confirm the total and that the same member cannot join two teams.
7. On a disposable local instance, inspect network requests: POSTs without a valid CSRF token must fail, direct GETs to the action/logout endpoints must not perform mutations. Repeated failed logins should hit the rate limit.
8. Confirm no secrets, private data, or SQL backups are in the Git staging area before publishing.

These are instructions for follow-up runtime verification, not a claim that the tests were executed in this environment.
