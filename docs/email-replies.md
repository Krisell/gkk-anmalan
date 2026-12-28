# Email replies

Admins get drafts of replies to emails to the club at `/admin/email-replies` (_Mejlsvar_). They paste an email, Claude
writes a draft and notes about what to check, and they send it themselves from the club's inbox.

While it is tried out, only superadmins have access. To open it for all admins, remove `SuperadminMiddleware` from its
routes in `routes/web.php` and the condition around its link in `Navigation.vue`.

Every draft is a separate request, so nothing is mixed between emails. It is based on:

- the instructions in `resources/prompts/email-reply.md`
- the pages _Medlemskap_ and _Prova på_ on the website, whose source code is sent along, so that the fees and dates are
  the same as there
- the facts and examples that the admins edit on the page. They are only in the database, since this repository is
  public. Don't put them in a seeder or a migration.

## Personal data

- Personnummer, phone numbers and email addresses are removed on the server before the email is sent to Claude. Names,
  postal addresses and everything else are still there.
- Claude Sonnet 5.6 runs on Google Cloud, through the endpoint that only uses data centers in the EU (`eu`). Don't
  change the model to Opus 5.6 or Fable: they require that the emails are kept for up to 30 days.
- Neither the emails nor the replies are saved on the site. They are removed from the errors that are sent to Sentry
  (`App\Support\SentryEvents`).

## Setting it up

It is off until `EMAIL_REPLIES_GOOGLE_KEY` is set. Use a Google Cloud project of its own, not
`goteborg-kraftsportklubb`, whose web key is public:

1. Create the project, connect it to a billing account and turn on the API:

   ```bash
   gcloud projects create <project>
   gcloud billing projects link <project> --billing-account=<account>
   gcloud services enable aiplatform.googleapis.com --project=<project>
   ```

2. Turn on Claude Sonnet 5.6 for the project in
   [Model Garden](https://console.cloud.google.com/agent-platform/publishers/anthropic/model-garden/claude-sonnet-5-6),
   and accept the terms.
3. Set a [spend cap](https://docs.cloud.google.com/billing/docs/how-to/budgets-spend-caps) for the project. A draft
   costs around $0.05.
4. Create a service account that can only use the models, and a key for it:

   ```bash
   gcloud iam service-accounts create email-replies --project=<project>
   gcloud projects add-iam-policy-binding <project> --role=roles/aiplatform.user \
     --member=serviceAccount:email-replies@<project>.iam.gserviceaccount.com
   gcloud iam service-accounts keys create key.json \
     --iam-account=email-replies@<project>.iam.gserviceaccount.com
   ```

5. Set `EMAIL_REPLIES_GOOGLE_KEY` on Laravel Cloud to the output of `base64 -i key.json`, delete the file and redeploy.
