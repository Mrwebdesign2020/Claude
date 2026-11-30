# Mr. Webdesign — Brand rules

Read this before writing any copy, script, caption, video, social post or design for Mr. Webdesign.
Exact design tokens (colours, fonts, sizes, motion) are in `brand/brand.json`. Use those values; don't invent new ones.

## 1. Who we are

- **Mr. Webdesign** is a small, personal web partner for Dutch MKB businesses.
- **Promise:** *Websites die aanvragen opleveren.* (Websites that bring in enquiries.)
- **What we sell is a system, not a design:** website + Google-bedrijfsprofiel + reviews + follow-up, measured monthly.
- **Positioning line:** "Geen mooie plaatjes, maar meer klanten. Elke maand meetbaar."
- **Proof we may use:** 5.0/5 rating, "vertrouwd door 400+ groeiende bedrijven", live within 30 days, you see the design before you pay. Don't make up any other numbers. Only use client results that come from a real case.

## 2. Who we talk to

MKB owners with a **high order value** who run on **quotes and appointments**, where the owner makes the decision:

| Sector | Their pain | Our angle |
|---|---|---|
| Kozijnbedrijven | Paying for shared leads on platforms | Your own quote requests |
| Bouw & installatie (dakkapellen, veranda's, zonwering, verduurzaming, installatie) | Big jobs, unpredictable flow | Steady enquiries from your region |
| Beveiliging & facilitair | Long B2B sales cycles | Win long-term contracts |
| Makelaars & vastgoed | Competition on valuations | More waardebepalingen in your own area |
| Zakelijke dienstverleners (advies, juridisch, financieel) | One client = thousands of euros | Be the obvious choice online |

They're busy and practical. They don't care about pixels, frameworks or "modern design". They care about **aanvragen, kosten per klant and omzet**.

## 3. Voice and tone

- **Language:** Dutch. Use **je/jij**, never **u**.
- **Direct and honest.** Short sentences. Say it plainly, even when it's uncomfortable ("Een mooie website is niet genoeg.").
- **Results over looks.** Talk about enquiries, cost per client and revenue, not about design trends.
- **Partner, not agency.** "We", "samen", "direct contact". No layers, no account managers.
- **Calm confidence.** No hype, no exclamation-mark spam, no emojis in headlines (max 1 in a social caption, if any).
- **Structure we like:** problem → why it costs money → our approach → proof → one CTA.

**Words we use:** aanvragen, offerteaanvragen, klanten, meetbaar, systeem, strategie, vindbaarheid, je regio, eerlijk.
**Words we avoid:** "unieke uitstraling", "state-of-the-art", "ontzorgen", "full-service bureau", "synergie", "baanbrekend", "game changer", English buzzwords (growth hacking, funnel, leads* — *use "aanvragen" instead of "leads" in client-facing copy).

**Good:** "Je website ziet er netjes uit. Maar hoeveel aanvragen levert hij je per maand op?"
**Bad:** "Wij creëren unieke, state-of-the-art websites met een moderne uitstraling! 🚀🔥"

## 4. Visual style

Dark, calm, premium, editorial. Deep green with warm off-white and one orange accent.

**Colours** (full set in `brand/brand.json`):
- Background: deep teal-green `#0D3B3B`, fading to `#082525`, with a soft light glow top-right.
- Text: warm off-white `#F5F3EB`; secondary text `#B8B5AE`.
- Emphasis word / eyebrow labels / hand-drawn details: pale lime `#E7EFB1`.
- CTA buttons and star ratings only: burnt orange `#C94A28` with white text.
- Never use pure black or pure white backgrounds. Never use other bright colours.

**Typography:**
- Headlines: **Neue Montreal, bold, UPPERCASE, tight letter-spacing**.
- **Signature move:** one word in each headline set in *Libre Baskerville italic, lowercase*, in lime `#E7EFB1`, with a hand-drawn squiggle underline. Example: EEN WEBSITE DIE *aanvragen* OPLEVERT. Use it once per headline, never more.
- Body, buttons and subtitles: **Manrope**.
- Eyebrow labels: small, uppercase, letter-spaced, lime (e.g. "HET PROBLEEM").

**Shapes and details:**
- Pill buttons (fully rounded). Primary is orange fill; secondary is a transparent outline with a thin off-white border.
- Cards: very rounded (40px), barely-visible fill, thin 1px line borders.
- Hand-drawn lime arrow pointing at the CTA.
- Numbered steps as "01 / 02 / 03".

**Motion (video):** calm and confident. Fades and short slide-ups with ease `cubic-bezier(.2,.7,.2,1)`, staggered. No bounces, glitches, spins or flashy transitions.

**Logo:** `brand/assets/logo.svg` (off-white on dark, with an orange dot). The `mark.svg` is black, so recolour it to `#F5F3EB` on dark backgrounds.

## 5. Social video rules

- Format: 1080×1920 (9:16), 20–45 seconds.
- **Hook in the first 2 seconds:** a question or uncomfortable truth aimed at the owner ("Je betaalt per lead aan een platform?").
- One message per video. Max ~8 words on screen at a time.
- Subtitles word by word, in Manrope, with the current word in lime `#E7EFB1`.
- Keep text inside the safe area (see `videoTypeScale_1080x1920` in `brand.json`) so platform UI doesn't cover it.
- Always end on the logo plus **one** CTA: "Vraag een gratis scan aan — link in bio."
- Show other businesses' websites only anonymised or with permission.

## 6. The one CTA

Everything leads to the **gratis website-scan**: "We bekijken je website, je vindbaarheid in Google en de zoekvraag in je regio. Je krijgt drie concrete verbeterpunten."

## 7. Review checklist (run on every script before rendering)

1. Dutch, je/jij, no forbidden words?
2. Talks about aanvragen/klanten/omzet, not about design?
3. Every number is real (from section 1 or a real case)?
4. Hook in the first sentence, one message, one CTA (the gratis scan)?
5. Exactly one serif-italic emphasis word per headline?
6. No client names or screenshots without permission?
