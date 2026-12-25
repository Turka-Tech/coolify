# GitHub Actions secret behavior

## Findings

- GitHub Actions distinguishes **secrets** from **variables**. Secrets hold sensitive values and are encrypted before reaching GitHub. Variables are for non-sensitive configuration and render unmasked in workflow output. ([Secrets](https://docs.github.com/en/actions/concepts/security/secrets), [Variables](https://docs.github.com/en/actions/concepts/workflows-and-actions/variables))
- The Actions REST API can list or retrieve a secret's metadata without revealing its value. The single-secret response contains the name and timestamps, not the value. ([REST API: list and get secrets](https://docs.github.com/en/rest/actions/secrets#list-repository-secrets), [get a repository secret](https://docs.github.com/en/rest/actions/secrets#get-a-repository-secret))
- A secret can be **replaced**: the create-or-update endpoint requires a newly encrypted value and reports `204` for an update. It can also be deleted. This is replacement, not retrieval or editing the old contents. ([REST API: create or update](https://docs.github.com/en/rest/actions/secrets#create-or-update-a-repository-secret), [delete](https://docs.github.com/en/rest/actions/secrets#delete-a-repository-secret))
- GitHub's documented Actions settings flow asks for the secret value when adding it. The REST API explicitly does not reveal a saved value; GitHub's docs do not specify the exact post-save UI rendering, and do not document a partial-value preview such as the first four characters. ([Using secrets in GitHub Actions](https://docs.github.com/en/actions/how-tos/write-workflows/choose-what-workflows-do/use-secrets), [REST API: get a repository secret](https://docs.github.com/en/rest/actions/secrets#get-a-repository-secret))

## Product implication

For a GitHub Actions secret, keep the name visible, do not return its saved value, and allow replacement by entering a new value. Treat a normal Actions variable separately: its value is visible and intended for non-sensitive configuration. The exact GitHub UI after saving is not specified by these docs. This note reviews behavior only; it does not propose code changes.
