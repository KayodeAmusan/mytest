# ALOC integration map

Reviewed official documentation:

- Questions: <https://aloc.com.ng/docs/questions>
- Metadata and curriculum: <https://aloc.com.ng/docs/metadata>
- Assessment sessions and presets: <https://aloc.com.ng/docs/assessments>
- Explanations: <https://aloc.com.ng/docs/explanations>

## Used now

The hub uses provider assessment sessions so one sitting is stable and reconnectable. It consumes the question identifier, text, options, subject, exam type, year, passage/section/category, and the following metadata when returned: topic, subtopic, difficulty score, estimated time, tags, curriculum alignment and classification confidence. Session sections, difficulty breakdown and topics covered are retained when present.

The browser receives only the display-safe question payload. Correct answers and explanation data are removed before rendering. The answer key is held in an encrypted, expiring server cache and used during submission. Public questions are cached for the active session to avoid repeat provider calls on reconnect.

Attempts retain only the answer chosen and learning metadata needed for progress. Deterministic recommendations combine accuracy, evidence count, speed relative to estimated time, subtopic and curriculum metadata. Recommendations explicitly avoid treating fewer than three answers as a firm learning gap.

## Deliberately gated

ALOC explanations, similar-question discovery and provider trend/benchmark intelligence can consume higher-tier credits or create new product behavior. They default to off through:

- `ALOC_EXPLANATIONS_ENABLED=false`
- `ALOC_SIMILAR_QUESTIONS_ENABLED=false`
- `ALOC_PROVIDER_TRENDS_ENABLED=false`

They must not be enabled until pricing, credit budgets, content review, caching, privacy impact and fallback behavior are approved. The application’s own history and trend calculations do not require those higher-cost layers.

Full `jamb_utme_180` remains accepted at the API boundary but is not offered in the web setup yet. The web UI will expose it only after the multi-subject selection and section-navigation contract is verified against a live non-production ALOC account.

## Provider boundary

No learner name, email, telephone, school database identifier or guardian information is sent to ALOC. Requests contain only assessment parameters and an opaque session seed. Provider rate-limit, request ID and credit headers are recorded for operations without storing provider credentials.
