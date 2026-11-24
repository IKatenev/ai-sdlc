# Deployment and launch

<!-- No passwords or keys here: only where they are stored and who holds them. -->

- Environments (local / staging / production: URL, hosting, who has access): unknown
- Deploy method (Git/CI, SFTP, hosting tool, migration plugin): unknown
- Database and content migration plan: unknown
- Backups (tool, schedule, last tested restore date): unknown
- Rollback (trigger and exact steps): unknown
- DNS, SSL, email delivery (SMTP, SPF/DKIM): unknown

## Launch checklist
- [ ] Staging approved by the client
- [ ] Production backup taken and restore tested
- [ ] Deploy rehearsed on staging with the same steps
- [ ] Indexing allowed on production (no `noindex`), sitemap submitted
- [ ] Redirects, 404 page, forms and transactional emails work on production
- [ ] Payments switched to live mode and verified by the client with a real low-value order (shops)
- [ ] Caching/CDN configured and purged; cron/queues running
- [ ] Uptime monitoring, error logging and analytics active
- [ ] Key pages checked on a real mobile device after launch
