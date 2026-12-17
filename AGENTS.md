## Scope and context

- Start by identifying the smallest set of files needed.
- Do not inspect unrelated directories “for completeness”.
- Do not reload files already read unless they may have changed.
- Prefer reading relevant excerpts over entire large files.
- Do not use web searches when the repository contains the needed information.
- Avoid sub-agents unless parallel work provides a clear benefit.

## Implementation

- Preserve unrelated user changes and existing worktree state.
- Follow the nearest existing implementation pattern before introducing new abstractions.
- Avoid broad refactors while fixing a focused issue.
- Do not add dependencies unless the task cannot reasonably be completed without them.
- Use comments only when they explain non-obvious intent or constraints.

## Validation

- Match validation effort to the risk and scope of the change.
- Run linting and tests only for affected components first.
- Run the full suite only for cross-cutting or high-risk changes, or before final delivery when justified.
- Do not rerun unchanged successful checks.
- Inspect the final diff for accidental or unrelated changes.

## Communication

- Ask for clarification only when the missing information would materially change the implementation.
- Do not narrate routine commands; report meaningful progress and blockers.
- Keep final responses focused on outcome, changed files, tests, and unresolved risks.
- Stop once the requested acceptance criteria are satisfied.
