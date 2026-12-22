# Nigeria data-protection launch gate

The technical controls in this repository support compliance; they do not by themselves make a deployment compliant with the Nigeria Data Protection Act 2023 or the NDPC GAID 2025.

Before production launch, Auracle Technologies and every participating school must complete and approve:

1. A DPIA covering children, student profiling, learning recommendations, ALOC, Flutterwave, hosting, email, school integrations and the public learner service. Have the designated DPO review it.
2. A written role map. Schools will generally control school records; Auracle may be a processor for school use and a controller for direct public subscriptions and platform security. Reflect the actual decisions in contracts.
3. Controller–processor agreements, a subprocessor register, security schedules, deletion/return terms and audit responsibilities.
4. A records-of-processing register with purpose, lawful basis, data categories, recipients, location, retention and security controls for each workflow.
5. A child lawful-basis and age-assurance procedure. Public under-18 accounts currently open immediately and send the guardian a management notice with acknowledgement, suspension and deletion-request controls. This product choice is not itself proof of compliance: operations must document and approve the applicable Nigerian lawful basis, how guardian authority and age are verified without excessive collection, and when processing must be restricted.
6. A cross-border transfer assessment for each provider and hosting location, with the applicable adequacy, contract or other statutory basis recorded.
7. A retention schedule. Configure and enforce periods for raw answers, aggregated analytics, provider/API logs, billing records, consent evidence, access tokens and audit logs. Do not choose periods solely in code without owner approval.
8. A data-subject request process for access, correction, restriction, objection, portability and erasure, including identity verification and the operational response deadline.
9. A breach playbook that records every suspected breach, assesses risk, and supports NDPC notification within 72 hours where required and direct notification to affected people for high-risk incidents.
10. Registration and annual compliance obligations applicable to a data controller/processor of major importance, plus a published DPO/privacy contact.

Production gates:

- Rotate the ALOC key previously shared in chat and store the replacement only in the deployment secret store.
- Keep `PAST_QUESTIONS_PROVIDER_ENABLED=false` until provider credentials, DPIA, contracts and incident ownership are approved.
- Complete the placeholders in the public privacy notice (contact, final retention periods, lawful bases and live subprocessor locations).
- Test role boundaries, guardian links, exports/deletions, backup deletion, logs, rate limits and mobile accessibility in staging.
- Do not send student names, email addresses, phone numbers or raw school identifiers to ALOC. The provider receives assessment/session parameters only.
