# Project TODOs

This file tracks intentionally deferred work and upcoming implementation milestones.

## Authentication and protected application routes

- [ ] **Add the dashboard GET route when implementing authentication middleware.**
  - Register `GET /dashboard` with the route name `dashboard` inside the authenticated route group.
  - Protect the dashboard and subsequent application pages with the `auth` middleware.
  - Update dashboard navigation links and feature tests to use the named route.
  - **Current status:** The dashboard GET route is intentionally absent until authentication middleware is introduced. This is an agreed sequencing decision, not a defect in the current static UI.
