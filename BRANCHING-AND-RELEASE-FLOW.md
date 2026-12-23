# Cloud Bistro Git Branching and Release Flow

## Branch roles

- `main`: approved release source of truth. Changes arrive through reviewed pull requests from `dev`.
- `dev`: integration branch for completed work. Feature and fix pull requests target this branch.
- `production`: exact revision currently approved for VPS deployment. Update it from `main` only after production approval.
- `feature/<short-name>` and `fix/<short-name>`: short-lived work branches created from `dev` and deleted after merge.

## Required flow

1. Create feature/fix branches from `dev` and open pull requests back into `dev`.
2. Require applicable checks and review before merging; do not push directly to `dev` or `main`.
3. Promote a tested `dev` revision to `main` with a reviewed pull request.
4. After release approval, fast-forward or merge `main` into `production`. Only pushes to `production` deploy the web app to the VPS.
5. Start hotfixes from `main`, merge them into `main` through review, then back-merge `main` into `dev`.
6. Delete short-lived work branches after their pull requests are merged. Keep only `main`, `dev`, and `production` as persistent branches.

## Mobile app builds are not VPS deployments

`.github/workflows/mobile-release-build.yml` is a manually dispatched tenant mobile-app build workflow. It creates restaurant-specific Android/iOS artifacts. It is not the Cloud Bistro web application deployment workflow and must not be used to deploy the web application to the VPS.

## GitHub repository settings to enforce

Configure these in Settings > Rules > Rulesets (or Branch protection rules):

### `main`
- Require a pull request before merging.
- Require at least one approval (or an explicit owner approval if this is a single-maintainer repository).
- Require the relevant CI checks to pass.
- Require branches to be up to date before merging.
- Block force pushes and branch deletion.
- Restrict direct pushes; allow only maintainers to bypass where operationally necessary.

### `dev`
- Require pull requests before merging.
- Require applicable CI checks to pass.
- Block force pushes and branch deletion.
- Permit a maintainer bypass only for recovery.

### `production`
- Restrict updates to approved production promotions from `main`.
- Require deployment environment approval and block force pushes/deletion.

## VPS deployment

`.github/workflows/web-production-deploy.yml` deploys only from `production` and requires the `production` GitHub Environment plus the `VPS_HOST`, `VPS_USER`, `VPS_PORT`, and `SSH_PRIVATE_KEY` secrets. Keep runtime `.env` and credentials on the VPS; never commit them. Review deployment paths, health checks, and rollback behavior before promoting a new release.

## Current repository migration note

The consolidated source is staged on `dev` for review through a pull request to `main`. `production` remains on the existing production baseline until that release is explicitly approved. Do not force-push or delete any of the three persistent branches. Short-lived branches may be removed after their work is merged and verified.
