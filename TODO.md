# Project TODOs

This file tracks intentionally deferred work and upcoming implementation milestones.

## Authentication and protected application routes

- [ ] **Add the dashboard GET route when implementing authentication middleware.**
  - Register `GET /dashboard` with the route name `dashboard` inside the authenticated route group.
  - Protect the dashboard and subsequent application pages with the `auth` middleware.
  - Update dashboard navigation links and feature tests to use the named route.
  - **Current status:** The dashboard GET route is intentionally absent until authentication middleware is introduced. This is an agreed sequencing decision, not a defect in the current static UI.

- [ ] **Implement token-based password recovery using an email link.**
  - Replace the static `GET /reset-password` view route with a token-aware route, such as `GET /reset-password/{token}`, and use Laravel's conventional `password.reset` route name.
  - Generate and email a password-reset link containing the reset token; include the user's email address as a query parameter.
  - Pass the token to the reset-password view and submit it as a hidden form field alongside the email address and new password.
  - Implement the POST handler using Laravel's password broker to validate the token, enforce its expiry and one-time use, and update the password.
  - Add feature tests for valid, expired, invalid, and already-used reset tokens, as well as successful password updates.
  - **Current status:** The reset-password page and POST route are currently UI-preview/demo navigation only. Actual email delivery, token handling, and password updates are intentionally deferred.
