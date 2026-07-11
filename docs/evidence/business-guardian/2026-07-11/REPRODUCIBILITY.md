# BiKuBe Business Operating System Guardian — reproducibility manifest

## Source

- Skill: `bikube-business-guardian`
- Installation target: `C:\Users\New\AppData\Local\hermes\profiles\koder\skills\bikube\bikube-business-guardian\SKILL.md`
- SHA-256: `e7fc98832903857bb9df3f3f94553de5145082daf7dd57a7f59b7c6d833f35c0`
- Size at invocation: `3908` bytes
- Invocation evidence: `delivery-bulky-input.json`
- Evidence SHA-256: `da0b88496c07304e9e4156b41526103c741fb3c5e8f09ce284275b4eb7710685`

## Exact invocation method

Hermes `delegate_task` spawned one isolated leaf subagent. The prompt named the exact installed skill path/checksum, embedded the immutable evidence and required the Guardian verdict contract. Mutation permission was explicitly `NONE`. This proves a real isolated Guardian-contract execution; it does not claim that agency-agents exposes an independent stock-profile invocation endpoint.

## Bootstrap / reinstall

1. Start Hermes using profile `koder`.
2. Create the skill through Hermes `skill_manage(action='create', name='bikube-business-guardian', category='bikube', content=<reviewed SKILL.md>)`, or restore the reviewed skill directory to the installation target.
3. Run `skills_list(category='bikube')` and `skill_view(name='bikube-business-guardian')`.
4. Verify `sha256sum SKILL.md` equals the checksum above.
5. Query Graphify for the selected scenario and verify graph claims against read-only current code/runtime.
6. Build a secret-free immutable evidence JSON and hash it.
7. Invoke one isolated Hermes leaf subagent with the skill contract, input/hash, exact allowed verdicts and `mutation_permission=none`.
8. Persist input, output, checksums and Graphify query record under a date-scoped evidence directory.

## Requirements

- Hermes tools: `skill_view`, `delegate_task` and file/checksum tools.
- BiKuBe Graphify wrapper for project evidence.
- Optional read-only SSH/runtime query when current server evidence is required.
- No API credentials are stored in this manifest or evidence package.
- No `.env`, tokens, cookies, customer data, addresses or payment credentials are required.

`BIKUBE_AGENT_CONTEXT.md` is intentionally absent.
