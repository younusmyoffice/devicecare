# Optional assistant for mydeviceservice

## Launch state

Keep `AI_ENABLED=false`. Staff answer chats in **Support → Live chats**. The assistant is optional. The launch privacy notice describes staff support without an AI provider. A saved panel switch alone cannot enable the assistant in production.

## Approval before activation

The lawyer must approve this proposed processing row and revise the description of staff-only chat **before** activation. The owner must approve the processor, transfer arrangements, rates, model availability and budget. This proposed text does not change the published policy.

| Provider | Purpose and data | Location | Proposed disclosure |
| --- | --- | --- | --- |
| Anthropic | Optional support assistant, chat messages used to identify the support topic. Email addresses and phone numbers are masked before routing. | United States | If we enable the support assistant, we may transfer chat messages to Anthropic in the United States for processing. We use contractual and security safeguards for cross-border processing and apply transfer restrictions required by applicable law. |

Keep the current staff-only experience until counsel has reviewed actual contractual terms, subprocessors, region, retention and the updated published notice. Never send passwords, OTPs or payment details.

## Cost envelope

At the launch setting expected provider spend is ₹0 per month. An illustrative 30-day trial with a daily cap of 5,000 paise has a budget of ₹0–₹1,500 for model usage, before taxes. This is a budget scenario. Use current contracted rates and exchange rates to set paise per million input, output, cache read and cache write tokens. Verify provider-side spend limits separately. Local answers have no provider charge.

## Approved change procedure

1. After legal and owner sign-off, an authorised operator runs `deploy/set-production-env.sh ANTHROPIC_API_KEY` using the private input prompt. Never paste the value into a ticket, Git or a command argument.
2. Configure `AI_DRIVER=anthropic`, the approved `AI_MODEL` (blank defaults to `claude-haiku-5-5`), `AI_DAILY_BUDGET_PAISE` (default 0), `AI_INPUT_PAISE_PER_MILLION`, `AI_OUTPUT_PAISE_PER_MILLION`, `AI_CACHE_READ_PAISE_PER_MILLION` and `AI_CACHE_WRITE_PAISE_PER_MILLION` (all default 0). Zero rates prevent provider calls. Review saved AI settings, which override defaults, and the 40-message conversation limit.
3. Only after approval, set `AI_ENABLED=true` and enable the panel switch. Refresh the configuration cache and restart workers under the release procedure. Check the effective configuration without printing keys. Use synthetic, non-personal questions for authorised verification.
4. Verify staff handoff and the budget cut-off. To stop calls, disable the panel switch and set `AI_ENABLED=false`, refresh configuration and restart workers. Keep staff chat available.

## Answer boundaries

In repair-only mode the application renders catalogue data, shop settings, eligible PINs, repair rules and published policy links. Multiple matching topics can be routed by a masked, single-message classifier. It gets no action tools or transcript. Only a matching topic key can select a local answer. Staff handle unverified questions, payments, disputes, complaints and errors. Staff replies never pass through the model. Active chats, privacy requests and retention follow [the retention guide](DATA-RETENTION.md).
