# Acceptance criteria

<!-- Checked before launch, each item with evidence (command output, screenshot, report). Remove items that don't apply; add project-specific ones. -->

## Functional
- [ ] Every feature in `brief.md` works as specified (link the OpenSpec changes)
- [ ] Forms deliver (to the right inbox/CRM), with validation and spam protection

## Visual and UX
- [ ] Matches `design-sources.md` at the listed viewports and states
- [ ] No horizontal scroll from 390 px up; touch targets >= 44 px; readable text sizes

## Performance (mobile, key templates)
- [ ] LCP <= 2.5 s, INP <= 200 ms, CLS <= 0.1
- [ ] Lighthouse Performance >= 90 (target), Best Practices >= 95

## Accessibility
- [ ] WCAG 2.2 AA basics: keyboard navigation, visible focus, labels, alt text, contrast, reduced motion
- [ ] Lighthouse Accessibility = 100 (plus a manual keyboard pass)

## SEO
- [ ] Unique titles and descriptions, one H1 per page, canonical URLs
- [ ] sitemap.xml and robots.txt; redirects from old URLs; custom 404
- [ ] Structured data where relevant; Open Graph; analytics and Search Console ready
- [ ] Lighthouse SEO >= 95

## Security and legal
- [ ] No secrets in the repository; admin accounts and roles reviewed
- [ ] HTTPS everywhere; security headers where the stack allows
- [ ] Privacy policy, cookie consent if required, terms/returns for shops

## Commerce (shops only)
- [ ] See the store acceptance list in `.ai-sdlc/profile.md`

## Browsers and devices
- [ ] Latest Chrome, Safari (iOS), Firefox, Edge; Android Chrome
