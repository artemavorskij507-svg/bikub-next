# Guardian runtime invocation record

## Successful smoke test

- Method: Hermes CLI isolated one-shot.
- Command shape: `hermes --profile koder --skills bikube-business-guardian chat --quiet --query <embedded immutable evidence prompt>`.
- Hermes session: `20260711_234714_7e7553`.
- Exact skill path: `C:\Users\New\AppData\Local\hermes\profiles\koder\skills\bikube\bikube-business-guardian\SKILL.md`.
- Skill SHA-256: `e7fc98832903857bb9df3f3f94553de5145082daf7dd57a7f59b7c6d833f35c0`.
- Input: `delivery-bulky-input.json`.
- Decision/evidence SHA-256: `da0b88496c07304e9e4156b41526103c741fb3c5e8f09ce284275b4eb7710685`.
- Output: `delivery-bulky-verdict.json`.
- Output SHA-256: `487cbe0c61aa3c1f342efe34438b86ad916298cbd494a3b8ca166ffeb9d12b59`.
- Verdict: `MANUAL OPERATION ONLY`.
- Production mutations returned by Guardian: `false`.

The evidence payload was embedded in the prompt; the checksum was computed independently before invocation. No secrets or production customer records were supplied.

## Failed-contract attempt retained in narrative

Session `20260711_234538_118b67` was a real first attempt but is not accepted as the smoke-test result: it was asked to read a file while tool use was prohibited, so it correctly returned `BLOCKED` due to unread evidence. The invocation contract was corrected by embedding the immutable payload. This failed attempt caused no production mutation and is disclosed to avoid selective provenance.

## Mutation evidence

The Guardian process was instructed not to call tools and returned `production_mutations=false`. Application/database mutations in the broader wave were limited to separately documented disposable UAT fixtures, which were deleted with zero residue. Guardian itself did not mutate production or Graphify.
